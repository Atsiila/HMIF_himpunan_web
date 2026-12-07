<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\Department;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\MemberDue;
use App\Models\Program;
use App\Services\FileStorage;
use App\Services\NotificationService;
use App\Support\ReportData;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Modul Keuangan: transaksi + alur persetujuan, kategori, anggaran & realisasi,
 * iuran anggota, serta laporan bulanan/tahunan.
 *
 * Semua rute dijaga permission (finance.view / finance.manage / finance.approve /
 * finance.dues). Bukti transaksi disimpan di disk 'local' (storage/app/private) dan
 * hanya disajikan lewat showTransaction?bukti=1 — tidak pernah lewat URL publik.
 */
class FinanceController extends Controller
{
    private const DISK = 'local';

    private const EVIDENCE_FOLDER = 'bukti-keuangan';

    public function __construct(private readonly NotificationService $notifications) {}

    // ------------------------------------------------------------------ Dashboard keuangan

    public function index(Request $request)
    {
        $user = $request->user();
        $period = ReportData::resolvePeriod($request);

        $base = fn () => FinanceTransaction::query()->approved()
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id));

        $masuk = (float) $base()->where('type', 'income')->sum('amount');
        $keluar = (float) $base()->where('type', 'expense')->sum('amount');

        $awalBulan = now()->startOfMonth();
        $akhirBulan = now()->endOfMonth();

        $masukBulan = (float) $base()->where('type', 'income')
            ->whereBetween('transaction_date', [$awalBulan, $akhirBulan])->sum('amount');
        $keluarBulan = (float) $base()->where('type', 'expense')
            ->whereBetween('transaction_date', [$awalBulan, $akhirBulan])->sum('amount');

        $menunggu = $user->hasPermission('finance.approve')
            ? FinanceTransaction::query()->with(['category', 'submitter'])
                ->whereIn('status', ['pending', 'draft'])
                ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
                ->latest('transaction_date')->limit(10)->get()
            : collect();

        return view('admin.finance.index', [
            'period' => $period,
            'saldo' => $masuk - $keluar,
            'totalMasuk' => $masuk,
            'totalKeluar' => $keluar,
            'masukBulan' => $masukBulan,
            'keluarBulan' => $keluarBulan,
            'saldoBulan' => $masukBulan - $keluarBulan,
            'bulanLabel' => ReportData::MONTHS[now()->month],
            'jumlahTransaksi' => (clone $base())->count(),
            'menungguPersetujuan' => $menunggu,
            'chart' => $this->chartConfig($period),
            'trendingKeluar' => $this->topExpenseCategories($period),
        ]);
    }

    // ------------------------------------------------------------------ Transaksi

    public function transactions(Request $request)
    {
        $filters = $request->only(['q', 'type', 'kategori', 'status', 'bulan', 'departemen', 'program']);

        $query = FinanceTransaction::query()
            ->with(['category', 'program', 'department', 'submitter', 'approver'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($q) => $q->where('code', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        }

        foreach (['type' => 'type', 'kategori' => 'finance_category_id', 'status' => 'status',
            'departemen' => 'department_id', 'program' => 'program_id'] as $key => $column) {
            if ($request->filled($key)) {
                $query->where($column, $request->input($key));
            }
        }

        if ($request->filled('bulan')) {
            $date = Carbon::createFromFormat('Y-m', $request->string('bulan')->toString());
            $query->whereBetween('transaction_date', [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()]);
        }

        $paginator = $query->paginate(15)->withQueryString();

        $ringkas = clone $query;
        $masuk = (float) (clone $ringkas)->where('status', 'approved')->where('type', 'income')->sum('amount');
        $keluar = (float) (clone $query)->where('status', 'approved')->where('type', 'expense')->sum('amount');

        return view('admin.finance.transactions', [
            'transactions' => $paginator,
            'filters' => $filters,
            'ringkasMasuk' => $masuk,
            'ringkasKeluar' => $keluar,
            'categoryOptions' => FinanceCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'programOptions' => Program::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function createTransaction(Request $request)
    {
        return view('admin.finance.create', [
            'transaction' => new FinanceTransaction([
                'type' => 'expense',
                'transaction_date' => now()->toDateString(),
            ]),
            'period' => ReportData::resolvePeriod($request),
        ] + $this->formOptions());
    }

    public function storeTransaction(Request $request)
    {
        $data = $this->validateTransaction($request);

        $period = ReportData::resolvePeriod($request);

        if (! $period) {
            throw ValidationException::withMessages([
                'management_period_id' => 'Belum ada periode kepengurusan aktif. Aktifkan periode lewat menu Periode.',
            ]);
        }

        $user = $request->user();
        $langsungSetuju = $user->hasPermission('finance.approve');

        $transaction = DB::transaction(function () use ($data, $request, $period, $user, $langsungSetuju) {
            $transaction = new FinanceTransaction();
            $transaction->fill([
                'code' => $this->nextCode($data['transaction_date']),
                'management_period_id' => $period->id,
                'type' => $data['type'],
                'finance_category_id' => $data['finance_category_id'],
                'program_id' => $data['program_id'] ?? null,
                'department_id' => $data['department_id'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'amount' => $data['amount'],
                'description' => $data['description'],
                'status' => $langsungSetuju ? 'approved' : 'pending',
                'submitted_by' => $user->id,
            ]);

            if ($langsungSetuju) {
                $transaction->approved_by = $user->id;
                $transaction->approved_at = now();
            }

            if ($request->hasFile('evidence')) {
                $transaction->evidence_path = FileStorage::store(
                    $request->file('evidence'),
                    self::EVIDENCE_FOLDER,
                    'evidence',
                    self::DISK
                );
            }

            $transaction->payment_method = $data['payment_method'] ?? null;
            $transaction->save();

            $this->syncBudgetRealization($transaction, $data['budget_id'] ?? null);

            return $transaction;
        });

        audit('create', 'Mencatat transaksi ' . $transaction->code . ' sebesar ' . rupiah((float) $transaction->amount), $transaction);

        if (! $langsungSetuju) {
            $this->notifications->push(
                $this->notifications->usersWithPermission('finance.approve'),
                'Transaksi menunggu persetujuan',
                $transaction->code . ' — ' . rupiah((float) $transaction->amount),
                route('admin.finance.transactions.show', $transaction),
                'bi-hourglass-split',
                'warning'
            );
        }

        return redirect()
            ->route('admin.finance.transactions.show', $transaction)
            ->with('success', $langsungSetuju
                ? 'Transaksi tercatat dan langsung berstatus disetujui.'
                : 'Transaksi tercatat dan menunggu persetujuan.');
    }

    public function showTransaction(Request $request, FinanceTransaction $transaction)
    {
        // Serving bukti transaksi: rute ini sudah dijaga permission:finance.view.
        if ($request->query('bukti') !== null) {
            abort_unless($transaction->evidence_path, 404, 'Transaksi ini tidak memiliki bukti.');
            abort_unless(Storage::disk(self::DISK)->exists($transaction->evidence_path), 404, 'Berkas bukti tidak ditemukan.');

            $name = $transaction->code . '-bukti.' . pathinfo($transaction->evidence_path, PATHINFO_EXTENSION);

            return $request->boolean('unduh')
                ? Storage::disk(self::DISK)->download($transaction->evidence_path, $name)
                : Storage::disk(self::DISK)->response($transaction->evidence_path, $name);
        }

        $transaction->load(['category', 'program', 'department', 'period', 'submitter', 'approver', 'realizations.budget']);

        return view('admin.finance.show', compact('transaction'));
    }

    public function editTransaction(FinanceTransaction $transaction)
    {
        if (! $transaction->isEditable()) {
            return back()->with('error', 'Transaksi ' . $transaction->code . ' sudah disetujui dan terkunci. Buat transaksi koreksi baru.');
        }

        return view('admin.finance.edit', [
            'transaction' => $transaction,
            'period' => $transaction->period,
        ] + $this->formOptions());
    }

    public function updateTransaction(Request $request, FinanceTransaction $transaction)
    {
        if (! $transaction->isEditable()) {
            return back()->with('error', 'Transaksi ' . $transaction->code . ' sudah disetujui dan tidak bisa diubah. Buat transaksi koreksi baru.');
        }

        $data = $this->validateTransaction($request, $transaction);

        DB::transaction(function () use ($request, $transaction, $data) {
            $transaction->fill([
                'type' => $data['type'],
                'finance_category_id' => $data['finance_category_id'],
                'program_id' => $data['program_id'] ?? null,
                'department_id' => $data['department_id'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'amount' => $data['amount'],
                'description' => $data['description'],
            ]);

            if ($request->hasFile('evidence')) {
                FileStorage::delete($transaction->evidence_path, self::DISK);
                $transaction->evidence_path = FileStorage::store(
                    $request->file('evidence'),
                    self::EVIDENCE_FOLDER,
                    'evidence',
                    self::DISK
                );
            }

            $transaction->payment_method = $data['payment_method'] ?? null;
            $transaction->save();

            $this->syncBudgetRealization($transaction, $data['budget_id'] ?? null);
        });

        audit('update', 'Mengubah transaksi ' . $transaction->code, $transaction);

        return redirect()
            ->route('admin.finance.transactions.show', $transaction)
            ->with('success', 'Transaksi ' . $transaction->code . ' diperbarui.');
    }

    public function destroyTransaction(Request $request, FinanceTransaction $transaction)
    {
        if ($transaction->isApproved()) {
            return back()->with('error', 'Transaksi ' . $transaction->code . ' sudah disetujui dan tidak boleh dihapus. Buat transaksi koreksi baru sebagai pembatalnya.');
        }

        $transaction->realizations()->delete();
        $code = $transaction->code;
        $transaction->delete();

        audit('delete', 'Menghapus transaksi ' . $code, $transaction);

        return redirect()->route('admin.finance.transactions')->with('success', 'Transaksi ' . $code . ' dihapus.');
    }

    // ------------------------------------------------------------------ Alur persetujuan

    public function approveTransaction(Request $request, FinanceTransaction $transaction)
    {
        if ($transaction->isApproved()) {
            return back()->with('error', 'Transaksi ini sudah disetujui sebelumnya.');
        }

        if (! in_array($transaction->status, ['pending', 'draft', 'rejected'], true)) {
            return back()->with('error', 'Status transaksi tidak dapat disetujui dari kondisi saat ini.');
        }

        $transaction->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejected_reason' => null,
        ]);

        audit('update', 'Menyetujui transaksi ' . $transaction->code, $transaction);

        $this->notifySubmitter($transaction, 'Transaksi disetujui', 'Transaksi ' . $transaction->code . ' sebesar ' . rupiah((float) $transaction->amount) . ' telah disetujui.', 'bi-check-circle', 'success');

        return back()->with('success', 'Transaksi ' . $transaction->code . ' disetujui.');
    }

    public function rejectTransaction(Request $request, FinanceTransaction $transaction)
    {
        $data = $request->validate([
            'rejected_reason' => ['required', 'string', 'max:255'],
        ], [
            'rejected_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($transaction->isApproved()) {
            return back()->with('error', 'Transaksi yang sudah disetujui tidak bisa ditolak. Gunakan transaksi koreksi.');
        }

        $transaction->update([
            'status' => 'rejected',
            'rejected_reason' => $data['rejected_reason'],
            'approved_by' => null,
            'approved_at' => null,
        ]);

        audit('update', 'Menolak transaksi ' . $transaction->code, $transaction);

        $this->notifySubmitter($transaction, 'Transaksi ditolak', 'Transaksi ' . $transaction->code . ' ditolak: ' . $data['rejected_reason'], 'bi-x-circle', 'danger');

        return back()->with('success', 'Transaksi ' . $transaction->code . ' ditolak dan pembuatnya telah dinotifikasi.');
    }

    // ------------------------------------------------------------------ Kategori

    public function categories(Request $request)
    {
        $categories = FinanceCategory::query()
            ->withCount('transactions')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('admin.finance.categories', [
            'categories' => $categories,
            'totalTransaksi' => FinanceTransaction::count(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-]+$/', Rule::unique('finance_categories', 'code')],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Kode kategori hanya boleh huruf, angka, titik, dan tanda hubung.',
            'code.unique' => 'Kode kategori sudah dipakai.',
        ]);

        $category = FinanceCategory::create([
            'name' => $data['name'],
            'code' => Str::upper($data['code']),
            'type' => $data['type'],
            'is_active' => $request->boolean('is_active'),
        ]);

        audit('create', 'Menambah kategori keuangan ' . $category->name, $category);

        return back()->with('success', 'Kategori ' . $category->name . ' ditambahkan.');
    }

    public function destroyCategory(FinanceCategory $category)
    {
        $dipakai = $category->transactions()->count();

        if ($dipakai > 0) {
            return back()->with('error', "Kategori {$category->name} masih dipakai {$dipakai} transaksi dan tidak dapat dihapus.");
        }

        $name = $category->name;
        $category->delete();

        audit('delete', 'Menghapus kategori keuangan ' . $name, $category);

        return back()->with('success', 'Kategori ' . $name . ' dihapus.');
    }

    // ------------------------------------------------------------------ Anggaran & realisasi

    public function budgets(Request $request)
    {
        $period = ReportData::resolvePeriod($request);

        $budgets = Budget::query()
            ->with(['program', 'department', 'period'])
            ->with('realizations.transaction')
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
            ->orderBy('name')
            ->get();

        $totalAnggaran = (float) $budgets->sum('amount');
        $totalRealisasi = (float) $budgets->sum(fn ($b) => $b->realized);

        return view('admin.finance.budgets', [
            'budgets' => $budgets,
            'period' => $period,
            'totalAnggaran' => $totalAnggaran,
            'totalRealisasi' => $totalRealisasi,
            'sisa' => $totalAnggaran - $totalRealisasi,
            'programOptions' => Program::query()->where('management_period_id', $period?->id ?? 0)->orderBy('name')->pluck('name', 'id')->all(),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'periodOptions' => $this->periodOptions(),
        ]);
    }

    public function storeBudget(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999999'],
            'management_period_id' => ['nullable', 'integer', Rule::exists('management_periods', 'id')],
            'program_id' => ['nullable', 'integer', Rule::exists('programs', 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'allocated_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'amount.min' => 'Nilai anggaran tidak boleh negatif.',
        ]);

        $period = $data['management_period_id'] ?? ManagementPeriod::current()?->id;

        if (! $period) {
            throw ValidationException::withMessages([
                'management_period_id' => 'Periode kepengurusan wajib dipilih (belum ada periode aktif).',
            ]);
        }

        $budget = Budget::create([
            'management_period_id' => $period,
            'program_id' => $data['program_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'name' => $data['name'],
            'amount' => $data['amount'],
            'allocated_at' => $data['allocated_at'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
        ]);

        audit('create', 'Menambah anggaran ' . $budget->name . ' sebesar ' . rupiah((float) $budget->amount), $budget);

        return back()->with('success', 'Anggaran ' . $budget->name . ' disimpan.');
    }

    public function destroyBudget(Budget $budget)
    {
        $realisasi = $budget->realizations()->count();

        if ($realisasi > 0 && $budget->realized > 0) {
            return back()->with('error', "Anggaran {$budget->name} punya {$realisasi} realisasi tercatat dan tidak dapat dihapus. Arsipkan dengan menyetel nilai anggaran.");
        }

        $budget->realizations()->delete();
        $name = $budget->name;
        $budget->delete();

        audit('delete', 'Menghapus anggaran ' . $name, $budget);

        return back()->with('success', 'Anggaran ' . $name . ' dihapus.');
    }

    // ------------------------------------------------------------------ Iuran anggota

    public function dues(Request $request)
    {
        $period = ReportData::resolvePeriod($request);

        $filters = $request->only(['status', 'bulan', 'q', 'angkatan']);

        $query = MemberDue::query()
            ->with(['member', 'verifier', 'period'])
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('bulan'), function ($query) use ($request) {
                $date = Carbon::createFromFormat('Y-m', $request->string('bulan')->toString());
                $query->whereYear('due_for', $date->year)->whereMonth('due_for', $date->month);
            })
            ->when($request->filled('angkatan'), fn ($query) => $query->whereHas('member', fn ($q) => $q->where('batch', $request->input('angkatan'))))
            ->when(trim((string) $request->input('q')), function ($query) use ($request) {
                $search = trim((string) $request->input('q'));
                $query->whereHas('member', fn ($q) => $q->where('full_name', 'like', "%{$search}%")->orWhere('nim', 'like', "%{$search}%"));
            })
            ->orderByDesc('due_for')
            ->orderBy('id');

        $statistik = MemberDue::query()
            ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(amount),0) as tagihan, COALESCE(SUM(paid_amount),0) as tertagih')
            ->first();

        return view('admin.finance.dues', [
            'dues' => $query->paginate(20)->withQueryString(),
            'period' => $period,
            'filters' => $filters,
            'tagihan' => (float) ($statistik->tagihan ?? 0),
            'tertagih' => (float) ($statistik->tertagih ?? 0),
            'belumLunas' => MemberDue::query()
                ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
                ->where(fn ($q) => $q->where('status', 'unpaid')->orWhere('status', 'partial'))
                ->count(),
            'anggotaAktif' => Member::query()->where('status', 'aktif')->count(),
            'suggestedAmount' => (float) (MemberDue::query()->orderByDesc('id')->value('amount') ?? 25000),
            'angkatanOptions' => Member::query()->distinct()->orderByDesc('batch')->pluck('batch')->mapWithKeys(fn ($b) => [(int) $b => (string) $b])->all(),
        ]);
    }

    /**
     * Generate tagihan iuran untuk seluruh anggota aktif pada satu periode bulan.
     * Idempoten: satu baris per (anggota, periode kepengurusan, bulan tagihan).
     */
    public function generateDues(Request $request)
    {
        $data = $request->validate([
            'due_for' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'angkatan' => ['nullable', 'integer'],
            'only_active' => ['nullable', 'boolean'],
        ], [
            'due_for.date_format' => 'Bulan tagihan formatnya YYYY-MM, mis. 2026-11.',
        ]);

        $period = ManagementPeriod::current();

        if (! $period) {
            return back()->with('error', 'Belum ada periode kepengurusan aktif sehingga iuran tidak dapat dibuat.');
        }

        $dueFor = Carbon::createFromFormat('Y-m', $data['due_for'])->startOfMonth();

        $members = Member::query()
            ->when($request->boolean('only_active', true), fn ($query) => $query->where('status', 'aktif'))
            ->when($request->filled('angkatan'), fn ($query) => $query->where('batch', $data['angkatan']))
            ->orderBy('full_name')
            ->get(['id', 'full_name']);

        $dibuat = 0;
        $sudahAda = 0;

        DB::transaction(function () use ($members, $period, $dueFor, $data, &$dibuat, &$sudahAda) {
            foreach ($members as $member) {
                $due = MemberDue::query()
                    ->where('member_id', $member->id)
                    ->where('management_period_id', $period->id)
                    ->whereDate('due_for', $dueFor)
                    ->first();

                if ($due) {
                    $sudahAda++;

                    continue;
                }

                MemberDue::create([
                    'member_id' => $member->id,
                    'management_period_id' => $period->id,
                    'due_for' => $dueFor,
                    'amount' => $data['amount'],
                    'paid_amount' => 0,
                    'status' => 'unpaid',
                ]);

                $dibuat++;
            }
        });

        audit('create', 'Membuat tagihan iuran ' . ReportData::periodLabel((int) $dueFor->year, (int) $dueFor->month) . " ({$dibuat} tagihan baru)");

        return back()->with('success', "Tagihan iuran {$dueFor->format('m/Y')}: {$dibuat} dibuat, {$sudahAda} sudah ada sebelumnya (tidak diduplikasi).");
    }

    /** Mencatat pembayaran iuran, sebagian maupun lunas. */
    public function recordDue(Request $request, MemberDue $due)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(['cash', 'transfer', 'other'])],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'proof' => ['nullable', ...FileStorage::validationRules('evidence')],
        ], [
            'amount.gt' => 'Nilai pembayaran harus lebih besar dari nol.',
        ]);

        if ($due->status === 'paid') {
            return back()->with('error', 'Tagihan ' . $due->member?->full_name . ' sudah lunas.');
        }

        if ((float) $data['amount'] > $due->remaining) {
            return back()->with('error', 'Nilai pembayaran melebihi sisa tagihan ' . rupiah($due->remaining) . '.');
        }

        if ($request->hasFile('proof')) {
            FileStorage::delete($due->proof_path, self::DISK);
            $due->proof_path = FileStorage::store($request->file('proof'), self::EVIDENCE_FOLDER, 'evidence', self::DISK);
        }

        $due->paid_amount = (float) $due->paid_amount + (float) $data['amount'];
        $due->method = $data['method'];
        $due->paid_at = $data['paid_at'];
        $due->verified_by = $request->user()->id;
        $due->syncStatusFromPayments();
        $due->save();

        audit('update', 'Mencatat pembayaran iuran ' . ($due->member?->full_name ?? '#' . $due->member_id) . ' sebesar ' . rupiah((float) $data['amount']), $due);

        return back()->with('success', 'Pembayaran iuran ' . $due->member?->full_name . ' dicatat (' . $due->status . ' ).');
    }

    // ------------------------------------------------------------------ Laporan keuangan

    public function report(Request $request, ?string $period = null)
    {
        if ($period) {
            $request->query->set('period', $period);
        }

        $report = ReportData::finance($request);

        [$year, $month] = ReportData::resolveYearMonth($request);

        // Rekap 12 bulan untuk tahun terpilih (selalu ditampilkan bila tahun dipilih).
        $rekapBulanan = [];
        $transaksi = $year
            ? FinanceTransaction::query()->approved()->whereYear('transaction_date', $year)
                ->selectRaw('MONTH(transaction_date) as m, type, SUM(amount) as total, COUNT(*) as jumlah')
                ->groupBy('m', 'type')
                ->get()
            : collect();

        foreach (range(1, 12) as $m) {
            $masuk = (float) $transaksi->where('m', $m)->where('type', 'income')->sum('total');
            $keluar = (float) $transaksi->where('m', $m)->where('type', 'expense')->sum('total');

            $rekapBulanan[] = [
                'month' => $m,
                'label' => ReportData::MONTHS[$m],
                'masuk' => $masuk,
                'keluar' => $keluar,
                'net' => $masuk - $keluar,
                'jumlah' => (int) $transaksi->where('m', $m)->sum('jumlah'),
            ];
        }

        return view('admin.finance.report', [
            'report' => $report,
            'year' => $year,
            'month' => $month,
            'rekapBulanan' => $rekapBulanan,
            'years' => $this->availableYears(),
            'chart' => $year ? $this->chartConfig(null, $year) : null,
        ]);
    }

    // ------------------------------------------------------------------ Helper privat

    /** @return array<string, mixed> opsi form transaksi */
    private function formOptions(): array
    {
        return [
            'categoryOptions' => FinanceCategory::query()->where('is_active', true)->orderBy('type')->orderBy('name')
                ->get()->mapWithKeys(fn ($c) => [$c->id => $c->name . ' — ' . ($c->type === 'income' ? 'Pemasukan' : 'Pengeluaran')])->all(),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'programOptions' => Program::query()->orderBy('name')->pluck('name', 'id')->all(),
            'budgetOptions' => Budget::query()->where('management_period_id', ManagementPeriod::current()?->id ?? 0)
                ->orderBy('name')->pluck('name', 'id')->all(),
            'methodOptions' => FinanceTransaction::METHODS,
            'periodOptions' => $this->periodOptions(),
        ];
    }

    private function periodOptions(): array
    {
        return ManagementPeriod::query()->orderByDesc('year_start')->pluck('name', 'id')->all();
    }

    private function availableYears(): array
    {
        $years = FinanceTransaction::query()
            ->selectRaw('DISTINCT YEAR(transaction_date) as y')
            ->orderByDesc('y')
            ->pluck('y')
            ->map(fn ($y) => (int) $y)
            ->all();

        if (! $years) {
            $years = [(int) now()->year];
        }

        return $years;
    }

    /**
     * Aturan validasi transaksi (create + update).
     */
    private function validateTransaction(Request $request, ?FinanceTransaction $current = null): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'finance_category_id' => ['required', 'integer', Rule::exists('finance_categories', 'id')],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'description' => ['required', 'string', 'max:200'],
            'payment_method' => ['nullable', Rule::in(array_keys(FinanceTransaction::METHODS))],
            'program_id' => ['nullable', 'integer', Rule::exists('programs', 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'budget_id' => ['nullable', 'integer', Rule::exists('budgets', 'id')],
            'evidence' => ['nullable', ...FileStorage::validationRules('evidence')],
        ], [
            'description.max' => 'Uraian maksimal 200 karakter (ruang untuk penanda metode pembayaran).',
            'amount.gt' => 'Jumlah transaksi harus lebih besar dari nol.',
            'evidence.max' => 'Bukti transaksi maksimal 2 MB.',
            'evidence.mimes' => 'Bukti transaksi harus berupa PDF, JPG, atau PNG.',
        ]);

        $category = FinanceCategory::find($data['finance_category_id']);

        if (! $category) {
            throw ValidationException::withMessages(['finance_category_id' => 'Kategori tidak ditemukan.']);
        }

        if ($category->type !== $data['type']) {
            throw ValidationException::withMessages([
                'finance_category_id' => 'Kategori "' . $category->name . '" bertipe ' . ($category->type === 'income' ? 'pemasukan' : 'pengeluaran')
                    . ', tidak cocok dengan tipe transaksi yang dipilih.',
            ]);
        }

        if (! $current && $category->is_active === false) {
            throw ValidationException::withMessages(['finance_category_id' => 'Kategori ini sudah dinonaktifkan.']);
        }

        $data['transaction_date'] = Carbon::parse($data['transaction_date'])->toDateString();

        return $data;
    }

    /** TRX-YYYYMM-0001 dengan penguncian baris supaya tidak balapan. */
    private function nextCode(string $date): string
    {
        $prefix = 'TRX-' . Carbon::parse($date)->format('Ym') . '-';

        // Diurutkan berdasarkan nilai angka suffix, bukan string: kode lama bisa punya
        // lebar digit berbeda (TRX-202611-001 vs TRX-202611-0008) sehingga urutan string
        // akan menghasilkan nomor yang sudah terpakai dan menabrak unique index.
        $terakhir = FinanceTransaction::withTrashed()
            ->where('code', 'like', $prefix . '%')
            ->selectRaw('max(cast(substring(code, ?) as unsigned)) as seq', [strlen($prefix) + 1])
            ->lockForUpdate()
            ->value('seq');

        return $prefix . str_pad((string) (((int) $terakhir) + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Tautkan transaksi pengeluaran ke pos anggaran lewat budget_realizations. */
    private function syncBudgetRealization(FinanceTransaction $transaction, ?int $budgetId): void
    {
        $transaction->realizations()->delete();

        if (! $budgetId || $transaction->type !== 'expense') {
            return;
        }

        $budget = Budget::find($budgetId);

        if (! $budget) {
            return;
        }

        $transaction->realizations()->create([
            'budget_id' => $budget->id,
            'amount' => (float) $transaction->amount,
            'realized_at' => $transaction->transaction_date,
            'note' => 'Realisasi otomatis dari transaksi ' . $transaction->code,
        ]);
    }

    private function notifySubmitter(FinanceTransaction $transaction, string $title, string $body, string $icon, string $type): void
    {
        if ($transaction->submitter) {
            $this->notifications->push($transaction->submitter, $title, $body, route('admin.finance.transactions.show', $transaction), $icon, $type);
        }
    }

    /** Konfigurasi Chart.js untuk <canvas data-chart='...'> (dibaca resources/js/admin.js). */
    private function chartConfig(?ManagementPeriod $period, ?int $year = null): array
    {
        $anchor = $year ? Carbon::create($year, 1, 1) : now()->copy();
        $labels = [];
        $masuk = [];
        $keluar = [];

        $start = $year ? $anchor->copy() : $anchor->copy()->subMonths(11);

        $cursor = $start->copy();

        for ($i = 0; $i < 12; $i++) {
            $labels[] = ReportData::monthLabel((int) $cursor->month) . ' ' . $cursor->format('y');
            $masuk[] = (float) FinanceTransaction::query()->approved()->where('type', 'income')
                ->when($period, fn ($q) => $q->where('management_period_id', $period->id))
                ->whereYear('transaction_date', $cursor->year)->whereMonth('transaction_date', $cursor->month)
                ->sum('amount');
            $keluar[] = (float) FinanceTransaction::query()->approved()->where('type', 'expense')
                ->when($period, fn ($q) => $q->where('management_period_id', $period->id))
                ->whereYear('transaction_date', $cursor->year)->whereMonth('transaction_date', $cursor->month)
                ->sum('amount');
            $cursor->addMonth();
        }

        return [
            'type' => 'bar',
            'data' => [
                'labels' => $labels,
                'datasets' => [
                    ['label' => 'Pemasukan', 'data' => $masuk, 'backgroundColor' => 'rgba(16,185,129,.7)', 'borderRadius' => 4],
                    ['label' => 'Pengeluaran', 'data' => $keluar, 'backgroundColor' => 'rgba(239,68,68,.7)', 'borderRadius' => 4],
                ],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['position' => 'bottom']],
                'scales' => ['y' => ['beginAtZero' => true]],
            ],
        ];
    }

    /** Kategori pengeluaran terbesar pada periode aktif (untuk kartu ringkasan). */
    private function topExpenseCategories(?ManagementPeriod $period, int $limit = 5): array
    {
        $names = FinanceCategory::query()->pluck('name', 'id');

        return FinanceTransaction::query()->approved()->where('type', 'expense')
            ->when($period, fn ($q) => $q->where('management_period_id', $period->id))
            ->selectRaw('finance_category_id, SUM(amount) as total')
            ->groupBy('finance_category_id')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'name' => $names[$row->finance_category_id] ?? 'Kategori terhapus',
                'total' => (float) $row->total,
            ])
            ->all();
    }
}
