<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Aspiration;
use App\Models\Event;
use App\Models\FinanceTransaction;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\PositionAssignment;
use App\Models\Program;
use App\Models\Task;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(): Renderable
    {
        $user = auth()->user();
        $period = ManagementPeriod::current();
        $periodId = $period?->id;

        // ---------- Tile statistik (relevan per permission) ----------
        $stats = [];

        if ($user->hasPermission('members.view')) {
            $stats[] = [
                'label' => 'Anggota Aktif',
                'value' => Member::where('status', 'aktif')->count(),
                'icon' => 'bi-people-fill',
                'tone' => 'primary',
                'route' => 'admin.members.index',
            ];
        }

        if ($user->hasPermission('management.view') && $periodId) {
            $stats[] = [
                'label' => 'Jabatan Terisi',
                'value' => PositionAssignment::where('management_period_id', $periodId)
                    ->whereNull('ended_at')->count(),
                'icon' => 'bi-briefcase-fill',
                'tone' => 'info',
                'route' => 'admin.management.index',
            ];
        }

        if ($user->hasPermission('programs.view')) {
            $stats[] = [
                'label' => 'Program Berjalan',
                'value' => $this->programQuery($user, $periodId)->where('status', 'running')->count(),
                'icon' => 'bi-list-check',
                'tone' => 'success',
                'route' => 'admin.programs.index',
            ];
        }

        if ($user->hasPermission('tasks.view')) {
            $stats[] = [
                'label' => 'Tugas Belum Selesai',
                'value' => $this->taskQuery($user)->where('column', '!=', 'done')->count(),
                'icon' => 'bi-kanban-fill',
                'tone' => 'warning',
                'route' => 'admin.tasks.index',
            ];
        }

        if ($user->hasPermission('finance.approve')) {
            $stats[] = [
                'label' => 'Transaksi Menunggu',
                'value' => FinanceTransaction::where('status', 'pending')->count(),
                'icon' => 'bi-wallet2',
                'tone' => 'danger',
                'route' => 'admin.finance.transactions',
            ];
        }

        if ($user->hasPermission('events.view')) {
            $stats[] = [
                'label' => 'Kegiatan Mendatang',
                'value' => Event::upcoming()->count(),
                'icon' => 'bi-calendar-event-fill',
                'tone' => 'navy',
                'route' => 'admin.events.index',
            ];
        }

        if ($user->hasPermission('aspirations.view')) {
            $stats[] = [
                'label' => 'Aspirasi Baru',
                'value' => Aspiration::where('status', 'new')->count(),
                'icon' => 'bi-chat-quote-fill',
                'tone' => 'primary',
                'route' => 'admin.aspirations.index',
            ];
        }

        // ---------- Grafik Chart.js ----------
        $charts = [];

        if ($user->hasPermission('finance.view')) {
            $charts[] = [
                'title' => 'Tren Transaksi Keuangan per Bulan',
                'icon' => 'bi-graph-up-arrow',
                'config' => $this->financeTrendChart($periodId),
            ];
        }

        $charts[] = [
            'title' => 'Progres Program Kerja per Status',
            'icon' => 'bi-pie-chart-fill',
            'config' => $this->programStatusChart($user, $periodId),
        ];

        $charts[] = [
            'title' => 'Beban Tugas per Orang (Top 5)',
            'icon' => 'bi-bar-chart-fill',
            'config' => $this->taskLoadChart($user),
        ];

        // ---------- Aktivitas terbaru ----------
        $activityQuery = \App\Models\ActivityLog::query()->with('user')->latest();
        if (! $user->isSuperAdmin() && ! $user->hasPermission('logs.view')) {
            $activityQuery->where('user_id', $user->getKey());
        }
        $activities = $activityQuery->limit(8)->get();

        // ---------- Tugas milik saya ----------
        $myTasks = collect();
        if ($user->hasPermission('tasks.view') && $user->member) {
            $myTasks = Task::with('program')
                ->where('assigned_to', $user->member->id)
                ->where('column', '!=', 'done')
                ->orderByRaw("FIELD(priority,'urgent','high','medium','low')")
                ->limit(6)->get();
        }

        // ---------- Pengumuman terbaru ----------
        $announcements = collect();
        if ($user->hasPermission('announcements.view')) {
            $announcements = Announcement::whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderByDesc('published_at')->limit(5)->get();
        }

        // ---------- Notifikasi ----------
        $notifications = $user->notificationsLog()->limit(5)->get();

        // ---------- Aksi cepat sesuai permission ----------
        $quickActions = [];
        if ($user->hasPermission('programs.manage')) {
            $quickActions[] = ['route' => 'admin.programs.create', 'label' => 'Program Kerja', 'icon' => 'bi-list-check'];
        }
        if ($user->hasPermission('tasks.manage')) {
            $quickActions[] = ['route' => 'admin.tasks.create', 'label' => 'Tugas', 'icon' => 'bi-kanban-fill'];
        }
        if ($user->hasPermission('events.manage')) {
            $quickActions[] = ['route' => 'admin.events.create', 'label' => 'Kegiatan', 'icon' => 'bi-calendar-event-fill'];
        }
        if ($user->hasPermission('finance.manage')) {
            $quickActions[] = ['route' => 'admin.finance.transactions.create', 'label' => 'Transaksi', 'icon' => 'bi-cash-stack'];
        }
        if ($user->hasPermission('announcements.manage')) {
            $quickActions[] = ['route' => 'admin.announcements.create', 'label' => 'Pengumuman', 'icon' => 'bi-megaphone-fill'];
        }

        return view('admin.dashboard.index', compact(
            'user', 'period', 'stats', 'charts', 'activities', 'myTasks',
            'announcements', 'notifications', 'quickActions'
        ));
    }

    /** Query program yang boleh dilihat user (super/ketua melihat semua; kepala departemen tetap semua view). */
    private function programQuery($user, ?int $periodId)
    {
        $query = Program::query();
        if ($periodId) {
            $query->where('management_period_id', $periodId);
        }

        return $query;
    }

    private function taskQuery($user)
    {
        return Task::query();
    }

    private function financeTrendChart(?int $periodId): array
    {
        $labels = [];
        $income = [];
        $expense = [];

        $query = FinanceTransaction::where('status', 'approved');
        if ($periodId) {
            $query->where('management_period_id', $periodId);
        }

        $rows = $query
            ->selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') ym, type, SUM(amount) total")
            ->groupBy('ym', 'type')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->type . '.' . $row->ym] = (float) $row->total;
        }

        // Enam bulan terakhir relatif terhadap sekarang, biar sumbu X stabil.
        $cursor = Carbon::now()->startOfMonth()->subMonths(5);
        for ($i = 0; $i < 6; $i++) {
            $key = $cursor->format('Y-m');
            $labels[] = $cursor->translatedFormat('M Y');
            $income[] = $map['income.' . $key] ?? 0;
            $expense[] = $map['expense.' . $key] ?? 0;
            $cursor = $cursor->copy()->addMonth();
        }

        return [
            'type' => 'line',
            'data' => [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => 'Pemasukan',
                        'data' => $income,
                        'borderColor' => '#10b981',
                        'backgroundColor' => 'rgba(16,185,129,.15)',
                        'tension' => 0.35,
                        'fill' => true,
                    ],
                    [
                        'label' => 'Pengeluaran',
                        'data' => $expense,
                        'borderColor' => '#ef4444',
                        'backgroundColor' => 'rgba(239,68,68,.15)',
                        'tension' => 0.35,
                        'fill' => true,
                    ],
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

    private function programStatusChart($user, ?int $periodId): array
    {
        $statuses = ['planned', 'running', 'finished', 'postponed', 'canceled'];
        $labels = ['Direncanakan', 'Berjalan', 'Selesai', 'Ditunda', 'Dibatalkan'];
        $colors = ['#06b6d4', '#1e4fd6', '#10b981', '#f59e0b', '#ef4444'];

        $counts = [];
        foreach ($statuses as $status) {
            $counts[] = $this->programQuery($user, $periodId)->where('status', $status)->count();
        }

        return [
            'type' => 'doughnut',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'data' => $counts,
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['position' => 'bottom']],
                'cutout' => '60%',
            ],
        ];
    }

    private function taskLoadChart($user): array
    {
        $rows = Task::query()
            ->whereNotNull('assigned_to')
            ->where('column', '!=', 'done')
            ->join('members', 'members.id', '=', 'tasks.assigned_to')
            ->selectRaw('members.full_name as name, COUNT(*) as total')
            ->groupBy('tasks.assigned_to', 'members.full_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return [
            'type' => 'bar',
            'data' => [
                'labels' => $rows->pluck('name')->all(),
                'datasets' => [[
                    'label' => 'Tugas Aktif',
                    'data' => $rows->pluck('total')->all(),
                    'backgroundColor' => '#1e4fd6',
                    'borderRadius' => 6,
                    'maxBarThickness' => 40,
                ]],
            ],
            'options' => [
                'indexAxis' => 'y',
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            ],
        ];
    }
}
