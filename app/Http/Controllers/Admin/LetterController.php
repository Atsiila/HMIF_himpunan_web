<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\LetterCategory;
use App\Models\Member;
use App\Models\OutgoingLetter;
use App\Models\PositionAssignment;
use App\Models\Program;
use App\Models\User;
use App\Services\FileStorage;
use App\Services\LetterNumberService;
use App\Services\NotificationService;
use App\Support\StatusLabel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Administrasi surat masuk & surat keluar.
 *
 * Semua berkas lampiran surat bersifat internal: disimpan di disk 'local'
 * (storage/app/private) dan hanya disajikan lewat metode controller yang
 * sudah dijaga middleware permission pada routes/admin.php.
 */
class LetterController extends Controller
{
    private const DISK = 'local';

    private const INCOMING_STATUS = ['new', 'disposed', 'archived'];

    private const OUTGOING_STATUS = ['draft', 'pending', 'approved', 'sent', 'archived'];

    public function __construct(
        private readonly LetterNumberService $letterNumbers,
        private readonly NotificationService $notifications,
    ) {}

    // ------------------------------------------------------------------ agenda

    public function index()
    {
        $recentIncoming = IncomingLetter::query()
            ->with('category')
            ->latest('received_date')
            ->limit(6)
            ->get();

        $recentOutgoing = OutgoingLetter::query()
            ->with(['category', 'signer'])
            ->latest('letter_date')
            ->limit(6)
            ->get();

        return view('admin.letters.index', [
            'incomingCount' => IncomingLetter::count(),
            'outgoingCount' => OutgoingLetter::count(),
            'newIncomingCount' => IncomingLetter::where('status', 'new')->count(),
            'draftOutgoingCount' => OutgoingLetter::where('status', 'draft')->count(),
            'sentOutgoingCount' => OutgoingLetter::whereIn('status', ['approved', 'sent'])->count(),
            'pendingDispositionCount' => Disposition::where('status', '!=', 'done')->count(),
            'recentIncoming' => $recentIncoming,
            'recentOutgoing' => $recentOutgoing,
            'openDispositions' => Disposition::query()
                ->with(['letter', 'toMember', 'department'])
                ->where('status', '!=', 'done')
                ->latest()
                ->limit(6)
                ->get(),
        ]);
    }

    // ------------------------------------------------------------------ surat masuk

    public function incoming(Request $request)
    {
        $query = IncomingLetter::query()->with(['category'])->withCount('dispositions');

        $this->applyIncomingFilters($query, $request);

        return view('admin.letters.incoming.index', [
            'letters' => $query->latest('received_date')->paginate(12)->withQueryString(),
            'categories' => $this->categoryOptions(),
            'filters' => $request->only(['q', 'kategori', 'status', 'dari', 'sampai']),
        ]);
    }

    public function createIncoming()
    {
        return view('admin.letters.incoming.create', [
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function storeIncoming(Request $request)
    {
        $data = $request->validate($this->incomingRules());

        if ($request->hasFile('file')) {
            $data['file_path'] = FileStorage::store($request->file('file'), 'surat/masuk', 'document', self::DISK);
        }

        $data['created_by'] = $request->user()->getKey();
        $data['status'] = in_array($data['status'] ?? '', self::INCOMING_STATUS, true) ? $data['status'] : 'new';

        $letter = IncomingLetter::create($data);
        audit('create', 'Menambah surat masuk ' . ($letter->sender) . ' — ' . $letter->subject, $letter);

        return redirect()
            ->route('admin.letters.incoming.show', $letter)
            ->with('success', 'Surat masuk berhasil disimpan di agenda.');
    }

    public function showIncoming(Request $request, IncomingLetter $letter)
    {
        if ($request->query('unduh') === '1') {
            return $this->streamAttachment($letter->file_path, $letter->subject ?: 'surat-masuk');
        }

        $letter->load(['category', 'creator', 'dispositions.toMember', 'dispositions.department', 'dispositions.fromUser']);

        return view('admin.letters.incoming.show', [
            'letter' => $letter,
            'memberOptions' => $this->memberOptions(),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function editIncoming(IncomingLetter $letter)
    {
        return view('admin.letters.incoming.edit', [
            'letter' => $letter,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function updateIncoming(Request $request, IncomingLetter $letter)
    {
        $data = $request->validate($this->incomingRules($letter));

        if ($request->hasFile('file')) {
            FileStorage::delete($letter->file_path, self::DISK);
            $data['file_path'] = FileStorage::store($request->file('file'), 'surat/masuk', 'document', self::DISK);
        }

        $letter->update($data);
        audit('update', 'Memperbarui surat masuk ' . $letter->letter_number, $letter);

        return redirect()
            ->route('admin.letters.incoming.show', $letter)
            ->with('success', 'Surat masuk diperbarui.');
    }

    public function destroyIncoming(IncomingLetter $letter)
    {
        $number = $letter->letter_number;
        $letter->delete();
        audit('delete', 'Menghapus surat masuk ' . $number, $letter);

        return redirect()
            ->route('admin.letters.incoming')
            ->with('success', 'Surat masuk dipindahkan ke arsip terhapus.');
    }

    // ------------------------------------------------------------------ disposisi

    public function storeDisposition(Request $request, IncomingLetter $letter)
    {
        $data = $request->validate([
            'to_member_id' => ['nullable', 'integer', Rule::exists('members', 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'note' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(['pending', 'processed', 'done'])],
        ], [
            'to_member_id.required_without' => 'Pilih anggota atau departemen tujuan disposisi.',
        ]);

        if (! ($data['to_member_id'] ?? null) && ! ($data['department_id'] ?? null)) {
            return back()->withInput()->withErrors([
                'to_member_id' => 'Disposisi harus ditujukan ke anggota atau departemen.',
            ]);
        }

        $disposition = $letter->dispositions()->create([
            'to_member_id' => $data['to_member_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'note' => $data['note'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'from_user_id' => $request->user()->getKey(),
        ]);

        $letter->update(['status' => 'disposed']);

        $this->notifyRecipients($disposition, $letter);

        audit('create', 'Memberi disposisi surat masuk ' . $letter->letter_number, $disposition);

        return back()->with('success', 'Disposisi tercatat dan penerima telah diberi notifikasi.');
    }

    public function updateDisposition(Request $request, Disposition $disposition)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'processed', 'done'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $previous = $disposition->status;
        $disposition->update($data);
        audit('update', 'Memperbarui disposisi #' . $disposition->getKey() . " dari $previous ke {$data['status']}", $disposition);

        if ($data['status'] === 'done' && $previous !== 'done' && $disposition->fromUser) {
            $disposition->letter()->loadMissing('category');
            $this->notifications->push(
                collect([$disposition->fromUser]),
                'Disposisi selesai',
                'Surat ' . $disposition->letter?->letter_number . ' sudah ditindaklanjuti.',
                $disposition->letter ? route('admin.letters.incoming.show', $disposition->letter) : null,
                'bi-check-circle',
                'success',
            );
        }

        return back()->with('success', 'Status disposisi diperbarui.');
    }

    // ------------------------------------------------------------------ surat keluar

    public function outgoing(Request $request)
    {
        $query = OutgoingLetter::query()->with(['category', 'signer']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('letter_number', 'like', "%$search%")
                    ->orWhere('subject', 'like', "%$search%")
                    ->orWhere('recipient', 'like', "%$search%");
            });
        }

        foreach ([['kategori', 'letter_category_id'], ['status', 'status']] as [$key, $column]) {
            if ($value = $request->query($key)) {
                $query->where($column, $value);
            }
        }

        if ($dari = $request->query('dari')) {
            $query->whereDate('letter_date', '>=', Carbon::parse($dari));
        }
        if ($sampai = $request->query('sampai')) {
            $query->whereDate('letter_date', '<=', Carbon::parse($sampai));
        }

        return view('admin.letters.outgoing.index', [
            'letters' => $query->latest('letter_date')->paginate(12)->withQueryString(),
            'categories' => $this->categoryOptions(),
            'statuses' => array_combine(self::OUTGOING_STATUS, array_map([StatusLabel::class, 'text'], self::OUTGOING_STATUS)),
            'filters' => $request->only(['q', 'kategori', 'status', 'dari', 'sampai']),
        ]);
    }

    public function createOutgoing()
    {
        return view('admin.letters.outgoing.create', [
            'categories' => $this->categoryOptions(),
            'programs' => $this->programOptions(),
            'members' => $this->memberOptions(),
        ]);
    }

    /**
     * Nomor surat keluar selalu dibuat otomatis oleh LetterNumberService saat
     * surat masih berstatus draft, sehingga urutan tidak pernah bolong karena
     * kesalahan ketik operator.
     */
    public function storeOutgoing(Request $request)
    {
        $data = $request->validate($this->outgoingRules());

        $category = LetterCategory::findOrFail($data['letter_category_id']);
        $letterDate = Carbon::parse($data['letter_date']);

        $data['letter_number'] = $this->letterNumbers->next($category->code, $letterDate);
        $data['created_by'] = $request->user()->getKey();
        $data['status'] = 'draft';

        if ($request->hasFile('file')) {
            $data['file_path'] = FileStorage::store($request->file('file'), 'surat/keluar', 'document', self::DISK);
        }

        $letter = OutgoingLetter::create($data);
        audit('create', 'Menyusun surat keluar ' . $letter->letter_number, $letter);

        return redirect()
            ->route('admin.letters.outgoing.show', $letter)
            ->with('success', 'Surat keluar dibuat dengan nomor otomatis ' . $letter->letter_number . '.');
    }

    public function showOutgoing(Request $request, OutgoingLetter $letter)
    {
        if ($request->query('unduh') === '1') {
            return $this->streamAttachment($letter->file_path, $letter->subject ?: 'surat-keluar');
        }

        $letter->load(['category', 'program', 'signer', 'creator']);

        return view('admin.letters.outgoing.show', [
            'letter' => $letter,
            'signerJabatan' => $this->signerJabatan($letter->signer),
            'statuses' => array_combine(self::OUTGOING_STATUS, array_map([StatusLabel::class, 'text'], self::OUTGOING_STATUS)),
        ]);
    }

    public function editOutgoing(OutgoingLetter $letter)
    {
        return view('admin.letters.outgoing.edit', [
            'letter' => $letter,
            'categories' => $this->categoryOptions(),
            'programs' => $this->programOptions(),
            'members' => $this->memberOptions(),
            'statuses' => array_combine(self::OUTGOING_STATUS, array_map([StatusLabel::class, 'text'], self::OUTGOING_STATUS)),
        ]);
    }

    public function updateOutgoing(Request $request, OutgoingLetter $letter)
    {
        $rules = $this->outgoingRules($letter);

        // Nomor surat tidak boleh diubah manual, dan terkunci setelah surat
        // keluar dari status draft (sudah disetujui/dikirim/diarsipkan).
        unset($rules['letter_number']);

        if ($this->isNumberLocked($letter)) {
            unset($rules['letter_category_id'], $rules['letter_date']);
            $request->merge([
                'letter_category_id' => $letter->letter_category_id,
                'letter_date' => $letter->letter_date?->toDateString(),
            ]);
        }

        $data = $request->validate($rules);

        if ($request->hasFile('file')) {
            FileStorage::delete($letter->file_path, self::DISK);
            $data['file_path'] = FileStorage::store($request->file('file'), 'surat/keluar', 'document', self::DISK);
        }

        if (! $this->isNumberLocked($letter)) {
            $kategoriBerubah = (int) $data['letter_category_id'] !== (int) $letter->letter_category_id;
            $tanggalBerubah = ($data['letter_date'] ?? null) !== $letter->letter_date?->toDateString();

            if ($kategoriBerubah || $tanggalBerubah) {
                $category = LetterCategory::findOrFail($data['letter_category_id']);
                $data['letter_number'] = $this->letterNumbers->next($category->code, Carbon::parse($data['letter_date']));
            }
        }

        $letter->update($data);
        audit('update', 'Memperbarui surat keluar ' . $letter->letter_number, $letter);

        return redirect()
            ->route('admin.letters.outgoing.show', $letter)
            ->with('success', 'Surat keluar diperbarui.');
    }

    public function destroyOutgoing(OutgoingLetter $letter)
    {
        if (in_array($letter->status, ['sent', 'archived'], true)) {
            return back()->with('error', 'Surat yang sudah dikirim/diarsipkan tidak boleh dihapus. Arsipkan lewat ubah status.');
        }

        $number = $letter->letter_number;
        $letter->delete();
        audit('delete', 'Menghapus surat keluar ' . $number, $letter);

        return redirect()->route('admin.letters.outgoing')->with('success', 'Draf surat keluar dihapus.');
    }

    public function updateOutgoingStatus(Request $request, OutgoingLetter $letter)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::OUTGOING_STATUS)],
        ]);

        $new = $data['status'];
        $previous = $letter->status;

        // Draft yang naik status wajib punya penanda tangan agar PDF sah.
        if ($previous === 'draft' && in_array($new, ['approved', 'sent'], true) && ! $letter->signed_by) {
            return back()->with('error', 'Tetapkan penanda tangan pada surat sebelum menyetujuinya.');
        }

        $letter->update(['status' => $new]);
        audit('update', 'Mengubah status surat keluar ' . $letter->letter_number . " dari $previous ke $new", $letter);

        if ($new === 'sent' && $previous !== 'sent') {
            $this->notifications->push(
                $this->notifications->usersWithPermission('letters.view'),
                'Surat terkirim: ' . $letter->letter_number,
                'Kepada ' . $letter->recipient . ' — ' . $letter->subject,
                route('admin.letters.outgoing.show', $letter),
                'bi-send',
                'success',
            );
        }

        return back()->with('success', 'Status surat diubah menjadi ' . ucfirst($new) . '.');
    }

    public function printOutgoing(OutgoingLetter $letter)
    {
        $letter->load(['category', 'signer', 'program']);

        $pdf = Pdf::loadView('admin.letters.print', [
            'letter' => $letter,
            'signerJabatan' => $this->signerJabatan($letter->signer),
            'organization' => setting('site_name', 'HMIF'),
            'shortName' => setting('site_short_name', 'HMIF'),
            'tagline' => setting('site_tagline', ''),
            'address' => setting('site_address', ''),
            'email' => setting('site_email', ''),
            'phone' => setting('site_phone', ''),
            'logo' => $this->logoPathForPrint(),
        ])->setPaper('a4', 'portrait');

        $name = 'Surat-' . str_replace('/', '-', $letter->letter_number) . '.pdf';

        return $pdf->stream($name);
    }

    // ------------------------------------------------------------------ kategori surat

    public function categories()
    {
        return view('admin.letters.categories', [
            'categories' => LetterCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'alpha_num', Rule::unique('letter_categories', 'code')],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'code.alpha_num' => 'Kode kategori hanya boleh huruf/angka, dipakai sebagai bagian nomor surat (mis. PRP).',
        ]);

        $data['code'] = strtoupper($data['code']);

        $category = LetterCategory::create($data);
        audit('create', 'Menambah kategori surat ' . $category->name . ' (' . $category->code . ')', $category);

        return back()->with('success', 'Kategori surat ditambahkan.');
    }

    public function destroyCategory(LetterCategory $category)
    {
        $dipakai = IncomingLetter::where('letter_category_id', $category->getKey())->count()
            + OutgoingLetter::where('letter_category_id', $category->getKey())->count();

        if ($dipakai > 0) {
            return back()->with('error', "Kategori {$category->name} masih dipakai $dipakai surat dan tidak dapat dihapus.");
        }

        $name = $category->name;
        $category->delete();
        audit('delete', 'Menghapus kategori surat ' . $name, $category);

        return back()->with('success', 'Kategori surat dihapus.');
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Nomor surat dianggap terbit sejak status bukan draft lagi.
     */
    private function isNumberLocked(OutgoingLetter $letter): bool
    {
        return $letter->status !== 'draft';
    }

    private function incomingRules(?IncomingLetter $letter = null): array
    {
        return [
            // Nomor surat masuk memakai nomor dari pengirim, bukan nomor internal HMIF.
            'letter_number' => ['required', 'string', 'max:80'],
            'reference_number' => [
                'nullable', 'string', 'max:80',
                Rule::unique('incoming_letters', 'reference_number')->ignore($letter?->getKey()),
            ],
            'letter_category_id' => ['nullable', 'integer', Rule::exists('letter_categories', 'id')],
            'sender' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date'],
            'received_date' => ['required', 'date'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(self::INCOMING_STATUS)],
            'file' => ['nullable', ...FileStorage::validationRules('document')],
        ];
    }

    private function outgoingRules(?OutgoingLetter $letter = null): array
    {
        return [
            'letter_number' => ['nullable', 'string', 'max:80'],
            'letter_category_id' => ['required', 'integer', Rule::exists('letter_categories', 'id')],
            'recipient' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'program_id' => ['nullable', 'integer', Rule::exists('programs', 'id')],
            'signed_by' => ['nullable', 'integer', Rule::exists('members', 'id')],
            'status' => ['nullable', Rule::in(self::OUTGOING_STATUS)],
            'file' => ['nullable', ...FileStorage::validationRules('document')],
        ];
    }

    private function applyIncomingFilters($query, Request $request): void
    {
        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('letter_number', 'like', "%$search%")
                    ->orWhere('reference_number', 'like', "%$search%")
                    ->orWhere('subject', 'like', "%$search%")
                    ->orWhere('sender', 'like', "%$search%");
            });
        }

        foreach ([['kategori', 'letter_category_id'], ['status', 'status']] as [$key, $column]) {
            if ($value = $request->query($key)) {
                $query->where($column, $value);
            }
        }

        if ($dari = $request->query('dari')) {
            $query->whereDate('received_date', '>=', Carbon::parse($dari));
        }
        if ($sampai = $request->query('sampai')) {
            $query->whereDate('received_date', '<=', Carbon::parse($sampai));
        }
    }

    private function categoryOptions(): array
    {
        return LetterCategory::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    private function programOptions(): array
    {
        return Program::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    private function memberOptions(): array
    {
        return Member::query()
            ->where('status', 'aktif')
            ->orderBy('full_name')
            ->pluck('full_name', 'id')
            ->all();
    }

    /**
     * Lampiran surat tidak pernah berada di disk public; unduh hanya lewat metode
     * ini sehingga middleware permission pada rute tetap menjadi lapisan keamanan.
     */
    private function streamAttachment(?string $path, string $label)
    {
        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404, 'Lampiran surat tidak ditemukan.');

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $name = \Illuminate\Support\Str::slug($label) . ($extension ? '.' . $extension : '.pdf');

        return Storage::disk(self::DISK)->download($path, $name);
    }

    /**
     * Notifikasi disposisi: anggota tujuan, lalu seluruh pengurus berakun pada
     * departemen tujuan bila disposisi ditujukan ke departemen.
     */
    private function notifyRecipients(Disposition $disposition, IncomingLetter $letter): void
    {
        $url = route('admin.letters.incoming.show', $letter);
        $title = 'Anda mendapat disposisi surat ' . $letter->letter_number;
        $body = $letter->subject . ($disposition->note ? ' — ' . $disposition->note : '');
        $recipients = collect();

        if ($disposition->toMember?->user) {
            $recipients->push($disposition->toMember->user);
        }

        if ($disposition->department) {
            $userIds = Member::query()
                ->whereIn('id', $disposition->department->memberIds())
                ->whereNotNull('user_id')
                ->pluck('user_id');

            $recipients = $recipients->merge(User::query()->whereIn('id', $userIds)->where('is_active', true)->get());
        }

        if ($recipients->isNotEmpty()) {
            $this->notifications->push($recipients->unique('id')->values(), $title, $body, $url, 'bi-envelope-paper', 'info');
        }
    }

    private function signerJabatan(?Member $member): ?string
    {
        if (! $member) {
            return null;
        }

        $assignment = PositionAssignment::query()
            ->with('position')
            ->where('member_id', $member->getKey())
            ->where(function ($q) {
                $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
            })
            ->orderByDesc('management_period_id')
            ->orderByDesc('id')
            ->first();

        return $assignment?->position?->name;
    }

    /**
     * DomPDF hanya boleh membaca berkas di dalam base_path (chroot), jadi logo
     * dikirim sebagai path sistem berkas, bukan URL.
     */
    private function logoPathForPrint(): ?string
    {
        $path = setting('site_logo');

        if (is_string($path) && $path !== '') {
            $candidate = public_path(ltrim($path, '/'));
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $fallback = public_path('images/logo-placeholder.svg');

        return is_file($fallback) ? $fallback : null;
    }
}
