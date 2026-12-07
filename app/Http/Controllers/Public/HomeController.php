<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Article;
use App\Models\Department;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\Partnership;
use App\Models\Position;
use App\Models\PositionTier;
use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;

class HomeController extends Controller
{
    public function index()
    {
        $period = ManagementPeriod::current();
        $periodId = $period?->id;

        return view('public.home', [
            'period' => $period,
            'statistics' => $this->statistics($periodId),
            'structure' => $this->board($periodId),
            'departments' => Department::query()
                ->where('is_published', true)
                ->when($periodId, fn (Builder $q) => $q->where('management_period_id', $periodId))
                ->orderBy('sort_order')
                ->withCount('positions')
                ->take(5)
                ->get(),
            'events' => Event::query()
                ->where('is_published', true)
                ->orderByDesc('start_at')
                ->take(3)
                ->get(),
            'upcomingCount' => Event::query()->where('is_published', true)->upcoming()->count(),
            'articles' => Article::query()
                ->published()
                ->with('category')
                ->latest('published_at')
                ->take(6)
                ->get(),
            'featured' => Article::query()
                ->published()
                ->where('is_featured', true)
                ->with('category')
                ->latest('published_at')
                ->first(),
            'albums' => GalleryAlbum::query()
                ->where('is_published', true)
                ->withCount('photos')
                ->with(['photos' => fn ($q) => $q->orderBy('sort_order')->take(1)])
                ->latest()
                ->take(6)
                ->get(),
            'achievements' => Achievement::query()
                ->where('is_published', true)
                ->with('member')
                ->latest('achieved_at')
                ->take(4)
                ->get(),
            'programs' => Program::query()
                ->where('is_published', true)
                ->when($periodId, fn (Builder $q) => $q->where('management_period_id', $periodId))
                ->with('department')
                ->orderBy('start_date')
                ->take(6)
                ->get(),
            'partnerships' => Partnership::query()
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Angka yang boleh tampil publik. Tidak ada rincian keuangan di sini.
     */
    private function statistics(?int $periodId): array
    {
        return [
            ['label' => 'Anggota Aktif', 'value' => Member::where('status', 'aktif')->count(), 'icon' => 'bi-people'],
            ['label' => 'Program Kerja', 'value' => Program::where('is_published', true)->when($periodId, fn ($q, $id) => $q->where('management_period_id', $id))->count(), 'icon' => 'bi-list-check'],
            ['label' => 'Kegiatan', 'value' => Event::where('is_published', true)->count(), 'icon' => 'bi-calendar-event'],
            ['label' => 'Prestasi', 'value' => Achievement::where('is_published', true)->count(), 'icon' => 'bi-trophy'],
        ];
    }

    /** Formasi satu tingkat di atas departemen untuk pratinjau struktur. */
    private function board(?int $periodId): array
    {
        if (! $periodId) {
            return [];
        }

        $order = PositionTier::coreSlugs() ?: ['ketua', 'wakil_ketua', 'sekretaris', 'bendahara'];

        $positions = Position::query()
            ->where('is_published', true)
            ->where('management_period_id', $periodId)
            ->whereIn('tier', $order)
            ->with(['assignments.member' => fn ($q) => $q->where('status', 'aktif')])
            ->get()
            ->sortBy(fn (Position $p) => array_search($p->tier, $order))
            ->values();

        return $positions->map(fn (Position $p) => [
            'position' => $p,
            'holder' => $p->assignments->first()?->member,
        ])->all();
    }
}
