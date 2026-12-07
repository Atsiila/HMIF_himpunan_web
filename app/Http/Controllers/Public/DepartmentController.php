<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Department;
use App\Models\Event;
use App\Models\ManagementPeriod;
use App\Models\Position;
use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;

class DepartmentController extends Controller
{
    public function index()
    {
        $period = ManagementPeriod::current();

        $departments = Department::query()
            ->where('is_published', true)
            ->when($period, fn (Builder $q) => $q->where('management_period_id', $period->id))
            ->with(['head', 'divisions' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order')])
            ->withCount('positions')
            ->orderBy('sort_order')
            ->get();

        return view('public.departments.index', ['period' => $period, 'departments' => $departments]);
    }

    public function show(Department $department)
    {
        abort_unless($department->is_published, 404);

        $department->load([
            'head',
            'divisions' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order')->with('head'),
        ]);

        $positions = Position::query()
            ->where('department_id', $department->id)
            ->where('is_published', true)
            ->with(['assignments.member', 'division'])
            ->orderBy('sort_order')
            ->get();

        return view('public.departments.show', [
            'department' => $department,
            'positions' => $positions,
            'programs' => Program::query()
                ->where('department_id', $department->id)
                ->where('is_published', true)
                ->orderByDesc('start_date')
                ->take(8)
                ->get(),
            'events' => Event::query()
                ->where('department_id', $department->id)
                ->where('is_published', true)
                ->orderByDesc('start_at')
                ->take(6)
                ->get(),
            'achievements' => Achievement::query()
                ->where('department_id', $department->id)
                ->where('is_published', true)
                ->latest('achieved_at')
                ->take(6)
                ->get(),
        ]);
    }
}
