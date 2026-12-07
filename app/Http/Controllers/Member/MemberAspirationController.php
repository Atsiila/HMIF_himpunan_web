<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\MemberDue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Aspirasi / kritik / saran milik anggota yang login, plus daftar iurannya.
 *
 * Anonymity decision (schema has no `user_id` on `aspirations`, only `member_id`):
 * when the member ticks "kirim tanpa nama", `name` and `email` are stored as NULL and
 * only `member_id` + `ip_address` remain, purely so the owner can still find the row
 * back in "aspirasi saya" and receive the pengurus response. Nothing readable from
 * those columns identifies the person, and `Aspiration::display_name` already returns
 * "Anonim" whenever `is_anonymous` is set.
 */
class MemberAspirationController extends Controller
{
    public const CATEGORIES = [
        'aspirasi' => 'Aspirasi',
        'kritik' => 'Kritik',
        'saran' => 'Saran',
        'pengaduan' => 'Pengaduan',
    ];

    public function index(Request $request): View
    {
        $member = $this->member($request);

        $aspirations = $this->ownedQuery($request, $member)
            ->with(['responses.user:id,name', 'department:id,name'])
            ->latest('created_at')
            ->paginate(10);

        return view('member.aspirations.index', [
            'aspirations' => $aspirations,
            'categories' => self::CATEGORIES,
            'departments' => $this->departmentOptions(),
            'stats' => [
                'total' => $this->ownedQuery($request, $member)->count(),
                'responded' => $this->ownedQuery($request, $member)->where('status', 'responded')->count(),
                'open' => $this->ownedQuery($request, $member)->whereIn('status', ['new', 'in_progress'])->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $member = $this->member($request);

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:5000'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'is_anonymous' => ['required', 'boolean'],
        ]);

        $anonymous = $request->boolean('is_anonymous');

        $aspiration = Aspiration::create([
            // Anonymous rows keep no readable identity at all.
            'name' => $anonymous ? null : $member->full_name,
            'email' => $anonymous ? null : ($member->email ?: $request->user()->email),
            'is_anonymous' => $anonymous,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'content' => $validated['content'],
            'department_id' => $validated['department_id'] ?? null,
            'status' => 'new',
            'member_id' => $member->getKey(),
            'ip_address' => $anonymous ? null : $request->ip(),
        ]);

        // Anonim: tidak dicatat di log aktivitas karena log menyimpan user_id pelapor.
        if (! $anonymous) {
            audit('create', 'Mengirim aspirasi: ' . $aspiration->title, $aspiration);
        }

        return redirect()->route('member.aspirations.show', $aspiration)
            ->with('success', $anonymous
                ? 'Aspirasi terkirim tanpa nama. Simpan tautan ini untuk melihat tanggapan pengurus.'
                : 'Aspirasi terkirim. Terima kasih atas masukan Anda.');
    }

    public function show(Request $request, Aspiration $aspiration): View
    {
        $this->assertOwner($request, $aspiration);

        $aspiration->load(['responses.user:id,name', 'department:id,name']);

        return view('member.aspirations.show', [
            'aspiration' => $aspiration,
            'categories' => self::CATEGORIES,
        ]);
    }

    /** Iuran anggota yang login beserta status pembayarannya. */
    public function dues(Request $request): View
    {
        $member = $this->member($request);

        $dues = MemberDue::query()
            ->where('member_id', $member->getKey())
            ->orderByDesc('due_for')
            ->get();

        return view('member.aspirations.dues', [
            'member' => $member,
            'dues' => $dues,
            'periodNames' => ManagementPeriod::query()->pluck('name', 'id')->all(),
            'total' => (float) $dues->sum('amount'),
            'paid' => (float) $dues->sum('paid_amount'),
            'outstanding' => (float) $dues->sum(fn (MemberDue $d) => max(0, (float) $d->amount - (float) $d->paid_amount)),
            'openCount' => $dues->where('status', '!=', 'paid')->count(),
        ]);
    }

    // ------------------------------------------------------------------ helpers

    private function member(Request $request): Member
    {
        $member = $request->user()->member;

        abort_if(! $member, 403, 'Akun Anda belum tertaut dengan data anggota HMIF. Hubungi Sekretaris.');

        return $member;
    }

    /** @return Builder<Aspiration> */
    private function ownedQuery(Request $request, Member $member): Builder
    {
        return Aspiration::query()->where('member_id', $member->getKey());
    }

    /** Ownership guard: another member's row is a 404, never a 200. */
    private function assertOwner(Request $request, Aspiration $aspiration): void
    {
        $member = $this->member($request);

        abort_if((int) $aspiration->member_id !== (int) $member->getKey(), 404);
    }

    /** @return array<int, string> */
    private function departmentOptions(): array
    {
        return Department::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
