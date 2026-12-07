<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\AchievementCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AchievementController extends Controller
{
    public function index(Request $request)
    {
        $query = Achievement::query()
            ->where('is_published', true)
            ->with(['member', 'department'])
            ->when($request->string('level')->value(), fn (Builder $q) => $q->where('level', $request->string('level')->value()))
            ->when($request->string('q')->value(), fn (Builder $q) => $q->where('title', 'like', '%' . $request->string('q')->value() . '%'))
            ->latest('achieved_at');

        return view('public.achievements.index', [
            'achievements' => $query->paginate(12)->withQueryString(),
            'grouped' => Achievement::query()
                ->where('is_published', true)
                ->with('member')
                ->latest('achieved_at')
                ->get()
                ->groupBy(fn (Achievement $a) => $a->achieved_at->year),
            'levels' => ['lokal' => 'Tingkat Lokal', 'nasional' => 'Tingkat Nasional', 'internasional' => 'Tingkat Internasional'],
            // achievements.category menyimpan slug; label yang dibaca pengunjung adalah namanya.
            'categories' => AchievementCategory::options(),
            'active' => $request->string('level')->value() ?: 'all',
        ]);
    }
}
