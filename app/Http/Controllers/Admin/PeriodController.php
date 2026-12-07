<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PeriodController extends Controller
{
    private const STATUSES = ['draft', 'active', 'archived'];

    public function __construct(private readonly NotificationService $notifications) {}

    // ------------------------------------------------------------------ list

    public function index(Request $request): View
    {
        $periods = ManagementPeriod::query()
            ->withCount(['departments', 'positions', 'assignments', 'programs'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], trim((string) $request->query('q'))) . '%';

                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->orderByDesc('year_start')
            ->orderByDesc('year_end')
            ->paginate(15)
            ->withQueryString();

        return view('admin.periods.index', [
            'periods' => $periods,
            'statuses' => self::STATUSES,
            'activePeriod' => ManagementPeriod::current(),
            'totals' => [
                'total' => ManagementPeriod::count(),
                'active' => ManagementPeriod::where('status', 'active')->count(),
                'archived' => ManagementPeriod::where('status', 'archived')->count(),
                'draft' => ManagementPeriod::where('status', 'draft')->count(),
            ],
        ]);
    }

    // ------------------------------------------------------------------ create & store

    public function create(): View
    {
        return view('admin.periods.create', [
            'period' => new ManagementPeriod([
                'name' => 'Kepengurusan ' . date('Y') . '/' . (date('Y') + 1),
                'code' => 'PER-' . date('Y') . 'A',
                'year_start' => (int) date('Y'),
                'year_end' => (int) date('Y') + 1,
                'status' => 'draft',
            ]),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        // Status active tidak boleh langsung dari form: memakai jalur aktivasi yang sama
        // supaya periode aktif sebelumnya ikut diarsipkan dan pengguna diberi notifikasi.
        $wanted = $data['status'] ?? 'draft';
        unset($data['status']);

        $period = ManagementPeriod::create($data + ['status' => 'draft']);

        audit('create', 'Membuat periode ' . $period->name . ' (' . $period->code . ')', $period);

        if ($wanted === 'active') {
            return $this->activatePeriod($period)
                ->with('success', 'Periode ' . $period->name . ' dibuat dan langsung diaktifkan.');
        }

        return redirect()
            ->route('admin.periods.show', $period)
            ->with('success', 'Periode ' . $period->name . ' tersimpan sebagai draft.');
    }

    // ------------------------------------------------------------------ show

    public function show(ManagementPeriod $period): View
    {
        $period->loadCount(['departments', 'divisions', 'positions', 'assignments', 'programs']);

        $departments = Department::query()
            ->withCount(['divisions', 'positions'])
            ->with('head')
            ->where('management_period_id', $period->getKey())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $corePositions = Position::query()
            ->with(['assignments.member'])
            ->where('management_period_id', $period->getKey())
            ->whereIn('tier', ['ketua', 'wakil_ketua', 'sekretaris', 'bendahara'])
            ->orderBy('sort_order')
            ->get();

        $activeMembers = PositionAssignment::query()
            ->where('management_period_id', $period->getKey())
            ->where(function ($q): void {
                $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
            })
            ->distinct()
            ->count('member_id');

        return view('admin.periods.show', [
            'period' => $period,
            'departments' => $departments,
            'corePositions' => $corePositions,
            'activeMembers' => $activeMembers,
            'canManage' => Gate::allows('management.manage'),
            'canArchive' => Gate::allows('management.archive'),
        ]);
    }

    // ------------------------------------------------------------------ edit & update

    public function edit(ManagementPeriod $period): View
    {
        return view('admin.periods.edit', [
            'period' => $period,
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, ManagementPeriod $period): RedirectResponse
    {
        $data = $request->validate($this->rules($period));

        $wanted = $data['status'] ?? $period->status;
        unset($data['status']);

        $period->update($data);

        audit('update', 'Mengubah periode ' . $period->name . ' (' . $period->code . ')', $period);

        if ($wanted !== $period->status) {
            if ($wanted === 'active') {
                return $this->activatePeriod($period)
                    ->with('success', 'Periode ' . $period->name . ' diperbarui dan diaktifkan.');
            }

            if ($wanted === 'archived' && Gate::allows('management.archive')) {
                $period->update(['status' => 'archived']);

                return redirect()
                    ->route('admin.periods.show', $period)
                    ->with('success', 'Periode ' . $period->name . ' diperbarui dan diarsipkan.');
            }
        }

        return redirect()
            ->route('admin.periods.show', $period)
            ->with('success', 'Perubahan periode tersimpan.');
    }

    // ------------------------------------------------------------------ activate & archive

    /**
     * Menggeser periode aktif. Hanya kolom status yang diubah: departemen, divisi, jabatan,
     * penugasan, program, dan transaksi milik periode lama tetap utuh sebagai arsip.
     */
    public function activate(Request $request, ManagementPeriod $period): RedirectResponse
    {
        if ($period->status === 'active') {
            return back()->with('error', 'Periode ' . $period->name . ' sudah menjadi periode aktif.');
        }

        return $this->activatePeriod($period)
            ->with('success', 'Periode ' . $period->name . ' aktif. Periode sebelumnya diarsipkan tanpa menghapus datanya.');
    }

    public function archive(Request $request, ManagementPeriod $period): RedirectResponse
    {
        if ($period->status === 'archived') {
            return back()->with('error', 'Periode ' . $period->name . ' sudah berada di arsip.');
        }

        $period->update(['status' => 'archived']);

        audit('update', 'Mengarsipkan periode ' . $period->name, $period);

        $this->notifications->push(
            $this->notifications->usersWithPermission('management.manage'),
            'Periode diarsipkan',
            'Periode ' . $period->name . ' telah dipindahkan ke arsip.',
            route('admin.periods.show', $period),
            'bi-archive-fill',
            'info'
        );

        // Mengarsipkan satu-satunya periode aktif meninggalkan papan kepengurusan kosong.
        if (ManagementPeriod::where('status', 'active')->doesntExist()) {
            return back()->with('error', 'Periode diarsipkan dan belum ada periode aktif baru; aktifkan satu periode agar papan kepengurusan kembali terisi.');
        }

        return back()->with('success', 'Periode ' . $period->name . ' diarsipkan.');
    }

    // ------------------------------------------------------------------ delete

    public function destroy(ManagementPeriod $period): RedirectResponse
    {
        if ($period->status !== 'draft') {
            return back()->with('error', sprintf(
                'Periode %s berstatus %s sehingga tidak boleh dihapus. Data periode aktif/arsip wajib dipertahankan; gunakan Arsip bila ingin menyembunyikannya dari papan kepengurusan.',
                $period->name,
                $period->status === 'active' ? 'aktif' : 'arsip'
            ));
        }

        $used = $period->departments()->count() + $period->positions()->count() + $period->assignments()->count();

        if ($used > 0) {
            return back()->with('error', 'Periode masih menampung ' . $used . ' data struktur organisasi. Kosongkan departemen/jabatan/penugasan lebih dahulu.');
        }

        $period->delete();

        audit('delete', 'Menghapus draft periode ' . $period->name . ' (' . $period->code . ')', $period);

        return redirect()->route('admin.periods.index')->with('success', 'Draft periode ' . $period->name . ' dihapus.');
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Inti aktivasi: arsipkan periode aktif lain, aktifkan periode tujuan, lalu kabari pengurus.
     * Tidak ada satu pun baris data lama yang dihapus di sini.
     */
    private function activatePeriod(ManagementPeriod $period): RedirectResponse
    {
        $previous = ManagementPeriod::query()
            ->where('status', 'active')
            ->where('id', '!=', $period->getKey())
            ->get();

        foreach ($previous as $old) {
            $old->update(['status' => 'archived']);
            audit('update', 'Mengarsipkan periode ' . $old->name . ' karena periode aktif berganti', $old);
        }

        $period->update(['status' => 'active']);
        audit('update', 'Mengaktifkan periode ' . $period->name . ' (' . $period->code . ')', $period);

        $this->notifications->push(
            $this->notifications->usersWithPermission('management.manage'),
            'Periode aktif berganti',
            sprintf(
                'Periode %s sekarang aktif%s. Seluruh data periode lama tetap tersimpan sebagai arsip.',
                $period->name,
                $previous->isNotEmpty() ? ', periode ' . $previous->pluck('name')->implode(', ') . ' diarsipkan' : ''
            ),
            route('admin.management.index'),
            'bi-calendar-range',
            'success'
        );

        return redirect()->route('admin.periods.show', $period);
    }

    /** @return array<string, mixed> */
    private function rules(?ManagementPeriod $period = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:255', Rule::unique('management_periods', 'code')->ignore($period?->getKey())],
            'year_start' => ['required', 'integer', 'min:1990', 'max:' . ((int) date('Y') + 10)],
            'year_end' => ['required', 'integer', 'min:1990', 'max:' . ((int) date('Y') + 25)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'show_in_archive' => ['required', 'boolean'],
        ];
    }
}
