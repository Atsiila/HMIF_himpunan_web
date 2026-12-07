<?php

namespace App\Support;

use App\Models\Budget;
use App\Models\Department;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\FinanceTransaction;
use App\Models\IncomingLetter;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\OutgoingLetter;
use App\Models\PositionAssignment;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * SATU sumber kebenaran untuk seluruh laporan (layar HTML, PDF, dan Excel).
 *
 * Setiap method mengembalikan struktur yang sama:
 *   ['title','subtitle','columns','rows','meta']
 * dengan columns = [['key','label','type']] dan rows berisi nilai skalar saja
 * (string|int|float|null) supaya bisa langsung dipakai tabel HTML, PDF, maupun Excel.
 */
class ReportData
{
    /**
     * @var array<string, array{method:string, title:string, icon:string, permission:?string, route:string}>
     *                                                                                                       Kunci = slug {type} pada rute /admin/laporan/{type}/pdf|excel.
     *                                                                                                       'route' = nama backend method ScreenReport (admin.reports.<route>).
     */
    public const TYPES = [
        'anggota' => ['method' => 'members', 'title' => 'Laporan Anggota', 'icon' => 'bi-people-fill', 'permission' => null, 'route' => 'members'],
        'pengurus' => ['method' => 'management', 'title' => 'Laporan Pengurus per Jabatan', 'icon' => 'bi-briefcase-fill', 'permission' => null, 'route' => 'management'],
        'program-kerja' => ['method' => 'programs', 'title' => 'Laporan Program Kerja', 'icon' => 'bi-list-check', 'permission' => null, 'route' => 'programs'],
        'kegiatan' => ['method' => 'events', 'title' => 'Laporan Kegiatan', 'icon' => 'bi-calendar-event-fill', 'permission' => null, 'route' => 'events'],
        'absensi' => ['method' => 'attendance', 'title' => 'Laporan Absensi Kegiatan', 'icon' => 'bi-person-check-fill', 'permission' => null, 'route' => 'attendance'],
        'keuangan' => ['method' => 'finance', 'title' => 'Laporan Keuangan', 'icon' => 'bi-wallet2', 'permission' => 'finance.view', 'route' => 'finance'],
        'surat' => ['method' => 'letters', 'title' => 'Laporan Surat Menyurat', 'icon' => 'bi-envelope-paper-fill', 'permission' => null, 'route' => 'letters'],
        'inventaris' => ['method' => 'inventory', 'title' => 'Laporan Inventaris', 'icon' => 'bi-box-seam-fill', 'permission' => null, 'route' => 'inventory'],
    ];

    /** @var array<int, string> nama bulan Bahasa Indonesia (APP_LOCALE proyek ini 'en'). */
    public const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function exists(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }

    /** @return array<int, string> */
    public static function slugs(): array
    {
        return array_keys(self::TYPES);
    }

    public static function icon(string $type): string
    {
        return self::TYPES[$type]['icon'] ?? 'bi-file-earmark-bar-graph';
    }

    /** Nama rute layar HTML, mis. admin.reports.members */
    public static function screenRoute(string $type): string
    {
        return 'admin.reports.' . (self::TYPES[$type]['route'] ?? 'index');
    }

    /** Permission tambahan yang wajib dimiliki untuk sebuah tipe laporan (selain reports.view). */
    public static function requiredPermission(string $type): ?string
    {
        return self::TYPES[$type]['permission'] ?? null;
    }

    /**
     * Dispatcher utama: dipakai controller HTML, PDF, dan Excel.
     *
     * @return array{title:string, subtitle:string, columns:array, rows:array, meta:array}
     */
    public static function build(string $type, ?Request $request = null): array
    {
        abort_unless(self::exists($type), 404, 'Jenis laporan tidak dikenal.');

        $method = self::TYPES[$type]['method'];

        return self::{$method}($request ?? Request::create('/'));
    }

    // ---------------------------------------------------------------- Anggota

    public static function members(Request $request): array
    {
        $status = $request->filled('status') ? $request->string('status')->toString() : null;
        $batch = $request->filled('batch') ? (int) $request->input('batch') : null;
        $q = $request->filled('q') ? trim((string) $request->input('q')) : null;

        $base = fn () => Member::query();

        $apply = fn ($query) => $query
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($batch, fn ($query) => $query->where('batch', $batch))
            ->when($q, function ($query) use ($q) {
                $query->where(fn ($query) => $query
                    ->where('nim', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%"));
            });

        $rows = $apply($base())
            ->orderBy('batch')->orderBy('full_name')
            ->get()
            ->map(fn (Member $m) => [
                'nim' => $m->nim,
                'full_name' => $m->full_name,
                'study_program' => $m->study_program,
                'batch' => (int) $m->batch,
                'gender' => $m->gender === 'L' ? 'Laki-laki' : ($m->gender === 'P' ? 'Perempuan' : '-'),
                'phone' => $m->phone ?: '-',
                'email' => $m->email ?: '-',
                'status' => $m->status,
                'joined_at' => $m->joined_at?->format('d/m/Y') ?? '-',
            ])
            ->all();

        $perStatus = $base()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'title' => 'Laporan Anggota',
            'subtitle' => 'Rekap data anggota' . ($status ? " dengan status {$status}" : '') . ($batch ? " angkatan {$batch}" : ''),
            'columns' => [
                ['key' => 'nim', 'label' => 'NIM'],
                ['key' => 'full_name', 'label' => 'Nama Lengkap'],
                ['key' => 'study_program', 'label' => 'Program Studi'],
                ['key' => 'batch', 'label' => 'Angkatan', 'type' => 'number'],
                ['key' => 'gender', 'label' => 'JKB'],
                ['key' => 'phone', 'label' => 'Telepon'],
                ['key' => 'email', 'label' => 'Email'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ['key' => 'joined_at', 'label' => 'Tanggal Masuk'],
            ],
            'rows' => $rows,
            'meta' => self::meta($rows, [
                'Total anggota' => count($rows),
                'Anggota aktif' => (int) ($perStatus['aktif'] ?? 0),
                'Cuti' => (int) ($perStatus['cuti'] ?? 0),
                'Non-aktif' => (int) ($perStatus['non_aktif'] ?? 0),
                'Alumni' => (int) ($perStatus['alumni'] ?? 0),
            ]),
            'filters' => [
                'status' => $status,
                'batch' => $batch,
                'q' => $q,
                'batches' => Member::query()->distinct()->orderByDesc('batch')->pluck('batch')->map(fn ($b) => (int) $b)->all(),
            ],
        ];
    }

    // -------------------------------------------------------------- Pengurus

    public static function management(Request $request): array
    {
        $period = self::resolvePeriod($request);

        $assignments = PositionAssignment::query()
            ->with(['position.department', 'position.division', 'member'])
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
            ->orderBy('management_period_id')
            ->get()
            ->sortBy([['position.tier', 'asc'], ['position.sort_order', 'asc'], ['position.name', 'asc'], ['member.full_name', 'asc']])
            ->map(fn (PositionAssignment $a) => [
                'position' => $a->position?->name ?? '-',
                'tier' => $a->position?->tier ?? '-',
                'department' => $a->position?->department?->name ?? ($a->position?->division?->department?->name ?? 'Pusat'),
                'division' => $a->position?->division?->name ?? '-',
                'member' => $a->member?->full_name ?? '-',
                'nim' => $a->member?->nim ?? '-',
                'started_at' => $a->started_at?->format('d/m/Y') ?? '-',
                'ended_at' => $a->ended_at?->format('d/m/Y') ?? '-',
            ])
            ->values()
            ->all();

        return [
            'title' => 'Laporan Pengurus per Jabatan',
            'subtitle' => 'Periode: ' . ($period?->name ?? 'semua periode'),
            'columns' => [
                ['key' => 'position', 'label' => 'Jabatan'],
                ['key' => 'tier', 'label' => 'Level'],
                ['key' => 'department', 'label' => 'Departemen'],
                ['key' => 'division', 'label' => 'Divisi'],
                ['key' => 'member', 'label' => 'Nama Pengurus'],
                ['key' => 'nim', 'label' => 'NIM'],
                ['key' => 'started_at', 'label' => 'Mulai'],
                ['key' => 'ended_at', 'label' => 'Selesai'],
            ],
            'rows' => $assignments,
            'meta' => self::meta($assignments, [
                'Total penugasan' => count($assignments),
                'Pengurus unik' => count(collect($assignments)->pluck('member')->unique()),
                'Periode' => $period?->code ?? 'semua',
            ]),
            'filters' => ['period_id' => $period?->id],
        ];
    }

    // ---------------------------------------------------------- Program kerja

    public static function programs(Request $request): array
    {
        $period = self::resolvePeriod($request);
        $status = $request->filled('status') ? $request->string('status')->toString() : null;

        $rows = Program::query()
            ->with(['department', 'pic'])
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('code')
            ->get()
            ->map(fn (Program $p) => [
                'code' => $p->code,
                'name' => $p->name,
                'department' => $p->department?->name ?? '-',
                'pic' => $p->pic?->full_name ?? '-',
                'status' => $p->status,
                'progress' => (float) $p->progress,
                'start_date' => $p->start_date?->format('d/m/Y') ?? '-',
                'end_date' => $p->end_date?->format('d/m/Y') ?? '-',
                'budget' => (float) $p->budget,
                'realization' => (float) $p->realization,
                'sisa' => (float) $p->budget - (float) $p->realization,
            ])
            ->all();

        return [
            'title' => 'Laporan Program Kerja',
            'subtitle' => 'Periode: ' . ($period?->name ?? 'semua periode'),
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'name', 'label' => 'Nama Program'],
                ['key' => 'department', 'label' => 'Departemen'],
                ['key' => 'pic', 'label' => 'Penanggung Jawab'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ['key' => 'progress', 'label' => 'Progres', 'type' => 'percent'],
                ['key' => 'start_date', 'label' => 'Mulai'],
                ['key' => 'end_date', 'label' => 'Selesai'],
                ['key' => 'budget', 'label' => 'Anggaran', 'type' => 'money'],
                ['key' => 'realization', 'label' => 'Realisasi', 'type' => 'money'],
                ['key' => 'sisa', 'label' => 'Sisa', 'type' => 'money'],
            ],
            'rows' => $rows,
            'meta' => self::meta($rows, [
                'Total program' => count($rows),
                'Selesai' => count(collect($rows)->where('status', 'finished')),
                'Berjalan' => count(collect($rows)->where('status', 'running')),
                'Total anggaran' => 'Rp' . number_format(array_sum(array_column($rows, 'budget')), 0, ',', '.'),
                'Total realisasi' => 'Rp' . number_format(array_sum(array_column($rows, 'realization')), 0, ',', '.'),
            ]),
            'filters' => ['period_id' => $period?->id, 'status' => $status],
        ];
    }

    // -------------------------------------------------------------- Kegiatan

    public static function events(Request $request): array
    {
        $period = self::resolvePeriod($request);
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $status = $request->filled('status') ? $request->string('status')->toString() : null;

        $rows = Event::query()
            ->with(['department', 'program'])
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
            ->when($year, fn ($query) => $query->whereYear('start_at', $year))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->withCount(['registrations', 'attendances'])
            ->orderByDesc('start_at')
            ->get()
            ->map(fn (Event $e) => [
                'title' => $e->title,
                'date' => $e->start_at?->format('d/m/Y H:i') ?? '-',
                'location' => $e->location ?? '-',
                'department' => $e->department?->name ?? '-',
                'program' => $e->program?->name ?? '-',
                'capacity' => $e->capacity ? (int) $e->capacity : null,
                'registrations' => (int) $e->registrations_count,
                'attendances' => (int) $e->attendances_count,
                'percent' => $e->registrations_count > 0 ? round($e->attendances_count / $e->registrations_count * 100, 1) : 0.0,
                'status' => $e->status,
            ])
            ->all();

        return [
            'title' => 'Laporan Kegiatan',
            'subtitle' => 'Periode: ' . ($period?->name ?? 'semua periode') . ($year ? " · tahun {$year}" : ''),
            'columns' => [
                ['key' => 'title', 'label' => 'Kegiatan'],
                ['key' => 'date', 'label' => 'Waktu'],
                ['key' => 'location', 'label' => 'Lokasi'],
                ['key' => 'department', 'label' => 'Departemen'],
                ['key' => 'capacity', 'label' => 'Kapasitas', 'type' => 'number'],
                ['key' => 'registrations', 'label' => 'Pendaftar', 'type' => 'number'],
                ['key' => 'attendances', 'label' => 'Hadir', 'type' => 'number'],
                ['key' => 'percent', 'label' => 'Kehadiran', 'type' => 'percent'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'meta' => self::meta($rows, [
                'Total kegiatan' => count($rows),
                'Selesai' => count(collect($rows)->where('status', 'finished')),
                'Akan datang' => count(collect($rows)->where('status', 'upcoming')),
                'Total kehadiran' => array_sum(array_column($rows, 'attendances')),
            ]),
            'filters' => ['period_id' => $period?->id, 'year' => $year, 'status' => $status],
        ];
    }

    // ---------------------------------------------------------------- Absensi

    public static function attendance(Request $request): array
    {
        $eventId = $request->filled('event_id') ? (int) $request->input('event_id') : null;
        $year = $request->filled('year') ? (int) $request->input('year') : null;

        // Model EventAttendance (milik modul kegiatan) tidak punya relasi ke petugas absensi,
        // jadi nama pengguna dicetak dari peta id => nama.
        $userNames = User::query()->pluck('name', 'id');

        $rows = EventAttendance::query()
            ->with(['event', 'member', 'registration'])
            ->when($eventId, fn ($query) => $query->where('event_id', $eventId))
            ->when($year, fn ($query) => $query->whereYear('checked_in_at', $year))
            ->orderBy('checked_in_at')
            ->get()
            ->map(function (EventAttendance $a) use ($userNames) {
                $name = $a->member?->full_name ?? $a->registration?->name ?? 'Peserta tanpa akun';

                return [
                    'event' => $a->event?->title ?? '-',
                    'date' => $a->event?->start_at?->format('d/m/Y') ?? '-',
                    'name' => $name,
                    'nim' => $a->member?->nim ?? ($a->registration?->nim ?: '-'),
                    'method' => $a->method === 'qr' ? 'QR' : 'Manual',
                    'checked_in_at' => $a->checked_in_at?->format('d/m/Y H:i') ?? '-',
                    'checked_in_by' => $userNames[$a->checked_in_by] ?? '-',
                ];
            })
            ->all();

        $events = Event::query()->orderByDesc('start_at')->get(['id', 'title'])->pluck('title', 'id');

        return [
            'title' => 'Laporan Absensi Kegiatan',
            'subtitle' => $eventId ? 'Kegiatan: ' . ($events[$eventId] ?? '#' . $eventId) : 'Semua kegiatan',
            'columns' => [
                ['key' => 'event', 'label' => 'Kegiatan'],
                ['key' => 'date', 'label' => 'Tanggal Kegiatan'],
                ['key' => 'name', 'label' => 'Nama Peserta'],
                ['key' => 'nim', 'label' => 'NIM'],
                ['key' => 'method', 'label' => 'Metode'],
                ['key' => 'checked_in_at', 'label' => 'Waktu Check-in'],
                ['key' => 'checked_in_by', 'label' => 'Dicatat oleh'],
            ],
            'rows' => $rows,
            'meta' => self::meta($rows, [
                'Total check-in' => count($rows),
                'Via QR' => count(collect($rows)->where('method', 'QR')),
                'Manual' => count(collect($rows)->where('method', 'Manual')),
                'Jumlah kegiatan' => count(collect($rows)->pluck('event')->unique()),
            ]),
            'filters' => ['event_id' => $eventId, 'year' => $year, 'events' => $events->all()],
        ];
    }

    // -------------------------------------------------------------- Keuangan

    public static function finance(Request $request): array
    {
        [$year, $month] = self::resolveYearMonth($request);
        $type = $request->filled('type') ? $request->string('type')->toString() : null;

        $query = FinanceTransaction::query()
            ->with(['category', 'program', 'department'])
            ->approved()
            ->when($year, fn ($query) => $query->whereYear('transaction_date', $year))
            ->when($month, fn ($query) => $query->whereMonth('transaction_date', $month))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->orderBy('transaction_date')
            ->orderBy('code');

        $income = (float) (clone $query)->where('type', 'income')->sum('amount');
        $expense = (float) (clone $query)->where('type', 'expense')->sum('amount');

        $rows = $query->get()->map(fn (FinanceTransaction $t) => [
            'code' => $t->code,
            'date' => $t->transaction_date?->format('d/m/Y') ?? '-',
            'type' => $t->type,
            'category' => $t->category?->name ?? '-',
            'description' => $t->uraian,
            'method' => $t->payment_method_label,
            'department' => $t->department?->name ?? '-',
            'program' => $t->program?->name ?? '-',
            'amount' => (float) $t->amount,
        ])->all();

        $perMonth = FinanceTransaction::query()
            ->approved()
            ->when($year, fn ($query) => $query->whereYear('transaction_date', $year))
            ->selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') as ym, type, SUM(amount) as total")
            ->groupBy('ym', 'type')
            ->pluck('total', 'type.ym');

        return [
            'title' => 'Laporan Keuangan',
            'subtitle' => self::periodLabel($year, $month),
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'date', 'label' => 'Tanggal'],
                ['key' => 'type', 'label' => 'Tipe', 'type' => 'badge'],
                ['key' => 'category', 'label' => 'Kategori'],
                ['key' => 'description', 'label' => 'Uraian'],
                ['key' => 'method', 'label' => 'Metode'],
                ['key' => 'amount', 'label' => 'Jumlah', 'type' => 'money'],
            ],
            'rows' => $rows,
            'meta' => self::meta($rows, [
                'Total pemasukan' => 'Rp' . number_format($income, 0, ',', '.'),
                'Total pengeluaran' => 'Rp' . number_format($expense, 0, ',', '.'),
                'Saldo' => 'Rp' . number_format($income - $expense, 0, ',', '.'),
                'Jumlah transaksi' => count($rows),
            ]),
            'summary' => [
                'income' => $income,
                'expense' => $expense,
                'saldo' => $income - $expense,
                'per_month' => $perMonth,
            ],
            'filters' => ['year' => $year, 'month' => $month, 'type' => $type],
        ];
    }

    // ----------------------------------------------------------------- Surat

    public static function letters(Request $request): array
    {
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $direction = $request->filled('direction') ? $request->string('direction')->toString() : null;

        $rows = [];

        if (! $direction || $direction === 'masuk') {
            foreach (IncomingLetter::query()->with('category')
                ->when($year, fn ($query) => $query->whereYear('received_date', $year))
                ->orderBy('received_date')->get() as $letter) {
                $rows[] = [
                    'sort' => $letter->received_date?->timestamp ?? 0,
                    'direction' => 'Masuk',
                    'number' => $letter->letter_number,
                    'date' => $letter->received_date?->format('d/m/Y') ?? '-',
                    'subject' => $letter->subject,
                    'partner' => $letter->sender,
                    'category' => $letter->category?->name ?? '-',
                    'status' => $letter->status,
                ];
            }
        }

        if (! $direction || $direction === 'keluar') {
            foreach (OutgoingLetter::query()->with('category')
                ->when($year, fn ($query) => $query->whereYear('letter_date', $year))
                ->orderBy('letter_date')->get() as $letter) {
                $rows[] = [
                    'sort' => $letter->letter_date?->timestamp ?? 0,
                    'direction' => 'Keluar',
                    'number' => $letter->letter_number,
                    'date' => $letter->letter_date?->format('d/m/Y') ?? '-',
                    'subject' => $letter->subject,
                    'partner' => $letter->recipient,
                    'category' => $letter->category?->name ?? '-',
                    'status' => $letter->status,
                ];
            }
        }

        usort($rows, fn ($a, $b) => $b['sort'] <=> $a['sort']);
        $rows = array_map(fn ($row) => array_diff_key($row, ['sort' => null]), $rows);

        return [
            'title' => 'Laporan Surat Menyurat',
            'subtitle' => $year ? "Tahun {$year}" : 'Semua tahun',
            'columns' => [
                ['key' => 'direction', 'label' => 'Arah'],
                ['key' => 'number', 'label' => 'Nomor Surat'],
                ['key' => 'date', 'label' => 'Tanggal'],
                ['key' => 'subject', 'label' => 'Perihal'],
                ['key' => 'partner', 'label' => 'Pengirim / Penerima'],
                ['key' => 'category', 'label' => 'Kategori'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ],
            'rows' => $rows,
            'meta' => self::meta($rows, [
                'Total surat' => count($rows),
                'Surat masuk' => count(collect($rows)->where('direction', 'Masuk')),
                'Surat keluar' => count(collect($rows)->where('direction', 'Keluar')),
                'Masih baru' => count(collect($rows)->where('status', 'new')),
            ]),
            'filters' => ['year' => $year, 'direction' => $direction],
        ];
    }

    // ----------------------------------------------------------- Inventaris

    public static function inventory(Request $request): array
    {
        $condition = $request->filled('condition') ? $request->string('condition')->toString() : null;
        $departmentId = $request->filled('department_id') ? (int) $request->input('department_id') : null;

        // InventoryItem (milik modul inventaris) tidak mendeklarasikan relasi department,
        // jadi nama departemen diambil lewat peta.
        $departmentNames = Department::query()->pluck('name', 'id');
        $borrowed = InventoryLoan::query()->where('status', 'borrowed')
            ->selectRaw('inventory_item_id, SUM(quantity) as total')
            ->groupBy('inventory_item_id')
            ->pluck('total', 'inventory_item_id');

        $rows = InventoryItem::query()
            ->when($condition, fn ($query) => $query->where('condition', $condition))
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->orderBy('code')
            ->get()
            ->map(fn (InventoryItem $i) => [
                'code' => $i->code,
                'name' => $i->name,
                'category' => $i->category,
                'quantity' => (int) $i->quantity,
                'unit' => $i->unit,
                'borrowed' => (int) ($borrowed[$i->id] ?? 0),
                'available' => (int) $i->quantity - (int) ($borrowed[$i->id] ?? 0),
                'condition' => $i->condition,
                'department' => $departmentNames[$i->department_id] ?? '-',
                'location' => $i->location ?? '-',
                'acquired_at' => $i->acquired_at?->format('d/m/Y') ?? '-',
            ])
            ->all();

        return [
            'title' => 'Laporan Inventaris',
            'subtitle' => 'Daftar barang milik organisasi',
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'name', 'label' => 'Nama Barang'],
                ['key' => 'category', 'label' => 'Kategori'],
                ['key' => 'quantity', 'label' => 'Jumlah', 'type' => 'number'],
                ['key' => 'unit', 'label' => 'Satuan'],
                ['key' => 'borrowed', 'label' => 'Dipinjam', 'type' => 'number'],
                ['key' => 'available', 'label' => 'Tersedia', 'type' => 'number'],
                ['key' => 'condition', 'label' => 'Kondisi', 'type' => 'badge'],
                ['key' => 'department', 'label' => 'Penanggung Jawab'],
                ['key' => 'location', 'label' => 'Lokasi'],
                ['key' => 'acquired_at', 'label' => 'Perolehan'],
            ],
            'rows' => $rows,
            'meta' => self::meta($rows, [
                'Jenis barang' => count($rows),
                'Total unit' => array_sum(array_column($rows, 'quantity')),
                'Sedang dipinjam' => array_sum(array_column($rows, 'borrowed')),
                'Kondisi baik' => count(collect($rows)->where('condition', 'baik')),
                'Rusak' => count(collect($rows)->filter(fn ($r) => str_starts_with((string) $r['condition'], 'rusak'))),
            ]),
            'filters' => ['condition' => $condition, 'department_id' => $departmentId],
        ];
    }

    // -------------------------------------------------------------- Utilitas

    /**
     * Format tampilan satu sel (dipakai view HTML maupun PDF).
     */
    public static function render(array $column, mixed $value): string
    {
        return match ($column['type'] ?? 'text') {
            'money' => rupiah($value),
            'percent' => rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',') . '%',
            'number' => $value === null ? '-' : number_format((float) $value, 0, ',', '.'),
            'badge' => $value === null || $value === '' ? '-' : StatusLabel::text((string) $value),
            default => (string) ($value !== null && $value !== '' ? $value : '-'),
        };
    }

    public static function meta(array $rows, array $labels): array
    {
        $meta = [];

        foreach ($labels as $label => $value) {
            $meta[] = ['label' => $label, 'value' => is_float($value) ? rupiah($value) : $value];
        }

        return $meta;
    }

    /** Ringkasan anggaran vs realisasi untuk layar/ekspor keuangan. */
    public static function budgetRows(?ManagementPeriod $period = null): array
    {
        return Budget::query()
            ->with(['program', 'department'])
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
            ->orderBy('name')
            ->get()
            ->map(fn (Budget $b) => [
                'name' => $b->name,
                'program' => $b->program?->name ?? '-',
                'department' => $b->department?->name ?? '-',
                'amount' => (float) $b->amount,
                'realized' => $b->realized,
                'remaining' => $b->remaining,
                'percent' => $b->usage_percent,
            ])
            ->all();
    }

    public static function resolvePeriod(Request $request): ?ManagementPeriod
    {
        if ($request->filled('period_id')) {
            $period = ManagementPeriod::find((int) $request->input('period_id'));

            if ($period) {
                return $period;
            }
        }

        return ManagementPeriod::current();
    }

    /** @return array{0: ?int, 1: ?int} tahun dan bulan filter */
    public static function resolveYearMonth(Request $request): array
    {
        $period = $request->filled('period') ? (string) $request->input('period') : null;
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $month = $request->filled('month') ? (int) $request->input('month') : null;

        if ($period) {
            $parts = explode('-', $period);
            $year = (int) $parts[0];
            $month = isset($parts[1]) ? (int) $parts[1] : null;
        }

        if ($month !== null && ($month < 1 || $month > 12)) {
            $month = null;
        }

        return [$year ?: null, $month];
    }

    public static function periodLabel(?int $year, ?int $month): string
    {
        if (! $year) {
            return 'Seluruh periode';
        }

        if ($month) {
            return self::MONTHS[$month] . ' ' . $year;
        }

        return "Tahun {$year}";
    }

    /** Label singkat bulan untuk sumbu grafik 12 bulan. */
    public static function monthLabel(int $month): string
    {
        return substr(self::MONTHS[$month] ?? (string) $month, 0, 3);
    }
}
