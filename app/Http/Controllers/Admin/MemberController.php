<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AnggotaExport;
use App\Http\Controllers\Controller;
use App\Imports\AnggotaImport;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\PositionAssignment;
use App\Models\User;
use App\Services\FileStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MemberController extends Controller
{
    public const STATUSES = [
        'aktif' => 'Aktif',
        'cuti' => 'Cuti',
        'non_aktif' => 'Non Aktif',
        'alumni' => 'Alumni',
    ];

    private const GENDERS = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

    // ------------------------------------------------------------------ list

    public function index(Request $request): View
    {
        $period = ManagementPeriod::current();

        $members = $this->filtered($request)
            ->with(['assignments.position.department', 'user'])
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        // Jabatan aktif periode berjalan, diambil sekali untuk seluruh halaman supaya tidak N+1.
        $positions = $this->activeAssignmentsFor($members->pluck('id'), $period);

        return view('admin.members.index', [
            'members' => $members,
            'positions' => $positions,
            'departments' => $this->departmentOptions($period),
            'batches' => Member::query()->distinct()->orderByDesc('batch')->pluck('batch'),
            'statuses' => self::STATUSES,
            'activePeriod' => $period,
            'totals' => $this->totals(),
        ]);
    }

    // ------------------------------------------------------------------ create & store

    public function create(): View
    {
        return view('admin.members.create', [
            'member' => new Member(['status' => 'aktif', 'batch' => (int) date('Y')]),
            'statuses' => self::STATUSES,
            'genders' => self::GENDERS,
            'userOptions' => $this->userOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        if ($request->hasFile('photo')) {
            $data['photo'] = FileStorage::store($request->file('photo'), 'members', 'image');
        }

        $member = Member::create($data);

        audit('create', 'Menambah anggota ' . $member->full_name . ' (NIM ' . $member->nim . ')', $member);

        return redirect()
            ->route('admin.members.show', $member)
            ->with('success', 'Anggota ' . $member->full_name . ' berhasil ditambahkan.');
    }

    // ------------------------------------------------------------------ show

    public function show(Member $member): View
    {
        $member->load(['user', 'assignments' => fn ($q) => $q
            ->with(['position.department', 'position.division', 'period'])
            ->orderByDesc('started_at')]);

        $periods = ManagementPeriod::withTrashed()->get()->keyBy('id');

        return view('admin.members.show', [
            'member' => $member,
            'periods' => $periods,
            'assignments' => $member->assignments,
            'dues' => $member->dues()->latest('due_for')->get(),
            'attendances' => $member->eventAttendances()->with('event')->latest('checked_in_at')->limit(30)->get(),
            'achievements' => $member->achievements()->latest('achieved_at')->get(),
            'loans' => $member->loans()->latest('borrowed_at')->limit(10)->get(),
            'activePeriod' => ManagementPeriod::current(),
        ]);
    }

    // ------------------------------------------------------------------ edit & update

    public function edit(Member $member): View
    {
        return view('admin.members.edit', [
            'member' => $member,
            'statuses' => self::STATUSES,
            'genders' => self::GENDERS,
            'userOptions' => $this->userOptions($member),
        ]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate($this->rules($member));

        if ($request->hasFile('photo')) {
            FileStorage::delete($member->photo);
            $data['photo'] = FileStorage::store($request->file('photo'), 'members', 'image');
        } else {
            unset($data['photo']);
        }

        $member->update($data);

        audit('update', 'Mengubah data anggota ' . $member->full_name . ' (NIM ' . $member->nim . ')', $member);

        return redirect()
            ->route('admin.members.show', $member)
            ->with('success', 'Perubahan anggota tersimpan.');
    }

    // ------------------------------------------------------------------ delete

    public function destroy(Member $member): RedirectResponse
    {
        $blocking = $this->blockingAssignments($member);

        if ($blocking->isNotEmpty()) {
            return back()->with('error', sprintf(
                'Anggota %s tidak dapat dihapus karena masih memegang jabatan aktif pada periode %s (%s). Akhiri atau lepas jabatan tersebut melalui menu Kepengurusan.',
                $member->full_name,
                $blocking->first()->period?->name ?? 'periode aktif',
                $blocking->pluck('position.name')->filter()->implode(', ')
            ));
        }

        $member->delete();

        audit('delete', 'Menghapus (arsip) anggota ' . $member->full_name . ' (NIM ' . $member->nim . ')', $member);

        return redirect()->route('admin.members.index')->with('success', 'Anggota dipindahkan ke arsip.');
    }

    // ------------------------------------------------------------------ export & import

    public function export(Request $request): BinaryFileResponse
    {
        $query = $this->filtered($request)->orderBy('batch')->orderBy('full_name');

        return Excel::download(new AnggotaExport($query), 'anggota-hmif-' . now()->format('Ymd-His') . '.xlsx');
    }

    /**
     * Template impor: file dengan baris header saja (tidak ada isi), tersedia xlsx dan csv.
     */
    public function importTemplate(Request $request): BinaryFileResponse
    {
        $isCsv = $request->query('format') === 'csv';

        // Query yang tidak mungkin mengembalikan baris: yang terkirim hanya header template.
        $headerOnly = Member::query()->whereRaw('1 = 0');

        $name = 'template-import-anggota.' . ($isCsv ? 'csv' : 'xlsx');

        return Excel::download(new AnggotaExport($headerOnly), $name);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $import = new AnggotaImport();

        try {
            Excel::import($import, $request->file('file'));
        } catch (Throwable $e) {
            Log::warning('Impor anggota gagal: ' . $e->getMessage());

            return back()->with('error', 'Berkas tidak dapat dibaca: ' . $e->getMessage());
        }

        $saved = $import->createdCount() + $import->updatedCount();
        audit('create', 'Impor anggota: ' . $saved . ' baris diproses', null);

        if ($saved === 0) {
            return back()->with('error', 'Tidak ada data yang tersimpan. Pastikan baris pertama berkas adalah header sesuai template.');
        }

        return back()->with('success', sprintf(
            'Impor selesai: %d anggota baru, %d diperbarui%s',
            $import->createdCount(),
            $import->updatedCount(),
            $import->problemCount() > 0 ? ', ' . $import->problemCount() . ' baris dilewati' : ''
        ));
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Query dasar hasil filter index/ekspor: pencarian nama & NIM, status, angkatan, departemen.
     *
     * @return Builder<Member>
     */
    private function filtered(Request $request): Builder
    {
        $search = trim((string) $request->query('q'));

        return Member::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';

                $query->where(function ($q) use ($like): void {
                    $q->where('full_name', 'like', $like)
                        ->orWhere('nim', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('batch'), fn ($q) => $q->where('batch', (int) $request->query('batch')))
            ->when($request->filled('department_id'), function ($query) use ($request): void {
                $query->whereHas('assignments.position', function ($position) use ($request): void {
                    $position->where('department_id', (int) $request->query('department_id'));
                });
            });
    }

    /**
     * Penugasan yang masih berjalan pada periode aktif, dikelompokkan per anggota.
     *
     * @param  \Illuminate\Support\Collection<int, int>  $memberIds
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, PositionAssignment>>
     */
    private function activeAssignmentsFor($memberIds, ?ManagementPeriod $period)
    {
        if ($period === null || $memberIds->isEmpty()) {
            return collect();
        }

        return PositionAssignment::query()
            ->with('position')
            ->whereIn('member_id', $memberIds)
            ->where('management_period_id', $period->getKey())
            ->where(function ($q): void {
                $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
            })
            ->get()
            ->groupBy('member_id');
    }

    /**
     * Jabatan aktif yang menggugurkan hak hapus anggota.
     *
     * @return \Illuminate\Support\Collection<int, PositionAssignment>
     */
    private function blockingAssignments(Member $member)
    {
        $period = ManagementPeriod::current();

        if ($period === null) {
            return collect();
        }

        return PositionAssignment::query()
            ->with('position')
            ->where('member_id', $member->getKey())
            ->where('management_period_id', $period->getKey())
            ->where(function ($q): void {
                $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', now()->toDateString());
            })
            ->get();
    }

    /** @return array<string, mixed> */
    private function rules(?Member $member = null): array
    {
        return [
            // Index unique di tabel members mencakup baris yang pernah dihapus, jadi pemeriksaan
            // tetap menyertakan soft delete supaya pesan validasi mendahului error SQL.
            'nim' => ['required', 'string', 'max:30', Rule::unique('members', 'nim')->ignore($member?->getKey())],
            'full_name' => ['required', 'string', 'max:255'],
            'study_program' => ['required', 'string', 'max:255'],
            'batch' => ['required', 'integer', 'min:1990', 'max:' . ((int) date('Y') + 10)],
            'email' => ['nullable', 'email:rfc', 'max:255', Rule::unique('members', 'email')->ignore($member?->getKey())],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'gender' => ['nullable', Rule::in(array_keys(self::GENDERS))],
            'joined_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('members', 'user_id')->ignore($member?->getKey())],
            'photo' => ['nullable', ...FileStorage::validationRules('image')],
        ];
    }

    /**
     * Akun yang belum punya kartu anggota, agar bisa ditautkan.
     *
     * @return array<int, string>
     */
    private function userOptions(?Member $member = null): array
    {
        return User::query()
            ->whereDoesntHave('member')
            ->orWhere('id', $member?->user_id)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (User $user) => [$user->getKey() => $user->name . ' — ' . $user->email])
            ->all();
    }

    /** @return array<int, string> */
    private function departmentOptions(?ManagementPeriod $period): array
    {
        if ($period === null) {
            return [];
        }

        return Department::query()
            ->where('management_period_id', $period->getKey())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /** @return array<string, int> */
    private function totals(): array
    {
        return [
            'total' => Member::count(),
            'aktif' => Member::where('status', 'aktif')->count(),
            'alumni' => Member::where('status', 'alumni')->count(),
            'tanpa_akun' => Member::whereNull('user_id')->count(),
        ];
    }
}
