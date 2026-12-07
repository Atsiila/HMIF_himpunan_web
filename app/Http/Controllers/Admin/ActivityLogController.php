<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Audit log (read-only). Rutenya sudah dijaga permission:logs.view, jadi hanya
 * pemegang hak tersebut yang bisa membaca baris log beserta IP dan user agent.
 */
class ActivityLogController extends Controller
{
    /** Label Indonesia untuk kolom action yang ditulis helper audit(). */
    private const ACTION_LABELS = [
        'create' => 'Membuat',
        'update' => 'Mengubah',
        'delete' => 'Menghapus',
        'login' => 'Masuk',
        'logout' => 'Keluar',
        'view' => 'Melihat',
        'export' => 'Mengekspor',
        'restore' => 'Memulihkan',
    ];

    public function index(Request $request)
    {
        $query = ActivityLog::query()->with('user.roles');

        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }

        if ($userId = $request->input('user')) {
            $query->where('user_id', $userId);
        }

        if ($module = $request->input('modul')) {
            $query->where('subject_type', $module);
        }

        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")
                ->orWhere('ip_address', 'like', "%{$search}%")
                ->orWhere('user_agent', 'like', "%{$search}%"));
        }

        foreach (['date_from', 'date_to'] as $key) {
            if ($value = $request->input($key)) {
                try {
                    $date = Carbon::createFromFormat('Y-m-d', (string) $value);
                } catch (\Exception) {
                    continue;
                }

                if ($key === 'date_from') {
                    $query->whereDate('created_at', '>=', $date);
                } else {
                    $query->whereDate('created_at', '<=', $date);
                }
            }
        }

        return view('admin.logs.index', [
            'logs' => $query->latest('id')->paginate(30)->withQueryString(),
            'filters' => $request->only(['action', 'user', 'modul', 'q', 'date_from', 'date_to']),
            'actionOptions' => $this->actionOptions(),
            'moduleOptions' => $this->moduleOptions(),
            'userOptions' => User::query()->orderBy('name')->pluck('name', 'id')->all(),
            'totalLog' => ActivityLog::count(),
            'hariIni' => ActivityLog::whereDate('created_at', today())->count(),
            'penggunaAktif' => ActivityLog::where('created_at', '>=', now()->subDays(7))->distinct('user_id')->count('user_id'),
        ]);
    }

    private function actionOptions(): array
    {
        $actions = ActivityLog::query()->distinct()->orderBy('action')->pluck('action')->all();

        $options = [];

        foreach ($actions as $action) {
            $options[$action] = self::ACTION_LABELS[$action] ?? Str::title((string) $action);
        }

        return $options;
    }

    private function moduleOptions(): array
    {
        $types = ActivityLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type')->all();

        $options = [];

        foreach ($types as $type) {
            $options[$type] = $type;
        }

        return $options;
    }
}
