<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\Department;
use App\Services\NotificationService;
use App\Support\StatusLabel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Aspirasi, kritik, saran, dan pengaduan dari anggota maupun publik.
 *
 * PRIVASI: untuk pengajuan dengan `is_anonymous = true`, kolom nama, email,
 * member_id, dan ip_address dihapus dari model sebelum dikirim ke view mana pun,
 * sehingga identitas pelapor tidak mungkin ikut ter-render lewat relasi.
 */
class AspirationController extends Controller
{
    private const STATUS = ['new', 'in_progress', 'responded', 'closed'];

    private const KATEGORI = ['aspirasi', 'kritik', 'saran', 'pengaduan'];

    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request)
    {
        $query = Aspiration::query()->with(['department', 'member'])->withCount('responses');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%$search%")->orWhere('content', 'like', "%$search%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($kategori = $request->query('kategori')) {
            $query->where('category', $kategori);
        }

        if ($request->query('anonim') !== null && $request->query('anonim') !== '') {
            $query->where('is_anonymous', $request->boolean('anonim'));
        }

        if ($departemen = $request->query('departemen')) {
            $query->where('department_id', $departemen);
        }

        $aspirations = $query->latest()->paginate(15)->withQueryString();

        // Masking hanya di memori; model yang sudah "dilindungi" tidak pernah di-save.
        $aspirations->getCollection()->transform(fn (Aspiration $aspiration) => $this->protectIdentity($aspiration));

        return view('admin.aspirations.index', [
            'aspirations' => $aspirations,
            'statusOptions' => array_combine(self::STATUS, array_map([StatusLabel::class, 'text'], self::STATUS)),
            'kategoriOptions' => array_combine(self::KATEGORI, array_map([StatusLabel::class, 'text'], self::KATEGORI)),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'filters' => $request->only(['q', 'status', 'kategori', 'anonim', 'departemen']),
            'totalBaru' => Aspiration::where('status', 'new')->count(),
            'totalAnonim' => Aspiration::where('is_anonymous', true)->count(),
            'totalBelumDitanggapi' => Aspiration::whereIn('status', ['new', 'in_progress'])->count(),
            'totalSemua' => Aspiration::count(),
        ]);
    }

    public function show(Request $request, Aspiration $aspiration)
    {
        // Tanpa relasi identitas tersembunyi: member hanya dimuat bila pengajuan
        // memang tidak anonim, lalu tetap disaring oleh protectIdentity().
        $aspiration->load(['department', 'responses.user', 'member']);

        $this->protectIdentity($aspiration);

        return view('admin.aspirations.show', ['aspiration' => $aspiration]);
    }

    public function updateStatus(Request $request, Aspiration $aspiration)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUS)],
        ]);

        $previous = $aspiration->status;
        $aspiration->update(['status' => $data['status']]);

        audit('update', 'Mengubah status aspirasi #' . $aspiration->getKey() . " dari $previous ke {$data['status']}", $aspiration);

        $this->notifyPelapor($aspiration, 'Status aspirasi diperbarui', 'Aspirasi Anda "' . ($aspiration->title) . '" kini berstatus ' . $data['status'] . '.');

        return back()->with('success', 'Status aspirasi diperbarui.');
    }

    public function respond(Request $request, Aspiration $aspiration)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $response = $aspiration->responses()->create([
            'user_id' => $request->user()->getKey(),
            'body' => $data['body'],
        ]);

        $aspiration->update(['status' => 'responded']);

        audit('create', 'Menanggapi aspirasi #' . $aspiration->getKey(), $response);

        $this->notifyPelapor($aspiration, 'Aspirasi Anda telah ditanggapi', $aspiration->title);

        return back()->with('success', 'Tanggapan tersimpan dan status aspirasi menjadi ditanggapi.');
    }

    public function destroy(Aspiration $aspiration)
    {
        $id = $aspiration->getKey();
        $judul = $aspiration->title;

        $aspiration->delete();
        audit('delete', 'Menghapus aspirasi #' . "$id — $judul", null);

        return redirect()->route('admin.aspirations.index')->with('success', 'Aspirasi dihapus permanen (tabel aspirasi tanpa soft delete).');
    }

    // ------------------------------------------------------------------ privasi

    /**
     * Buang identitas pelapor anonim dari objek model sebelum sampai ke view.
     */
    private function protectIdentity(Aspiration $aspiration): Aspiration
    {
        if ($aspiration->is_anonymous) {
            $aspiration->setAttribute('name', null);
            $aspiration->setAttribute('email', null);
            $aspiration->setAttribute('member_id', null);
            $aspiration->setAttribute('ip_address', null);
            $aspiration->unsetRelation('member');
            $aspiration->makeHidden(['name', 'email', 'member_id', 'ip_address']);
        }

        return $aspiration;
    }

    /**
     * Notifikasi hanya untuk pelapor yang memang memperkenalkan diri (non-anonim)
     * dan punya akun anggota, agar anonimitas tidak pernah bocor.
     */
    private function notifyPelapor(Aspiration $aspiration, string $title, string $body): void
    {
        if ($aspiration->is_anonymous) {
            return;
        }

        $penerima = $aspiration->member?->user ? collect([$aspiration->member->user]) : collect();

        if ($penerima->isNotEmpty()) {
            $this->notifications->push($penerima, $title, $body, route('member.aspirations.show', $aspiration->getKey()), 'bi-chat-quote', 'info');
        }
    }
}
