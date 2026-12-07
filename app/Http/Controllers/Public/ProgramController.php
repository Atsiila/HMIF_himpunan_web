<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ManagementPeriod;
use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        $period = ManagementPeriod::current();

        $programs = Program::query()
            ->where('is_published', true)
            ->when($period, fn (Builder $q) => $q->where('management_period_id', $period->id))
            ->with(['department', 'pic'])
            ->when($request->filled('department'), fn (Builder $q) => $q->where('department_id', $request->integer('department')))
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')->value()))
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = '%' . $request->string('q')->value() . '%';
                $q->where(fn (Builder $inner) => $inner->where('name', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->orderBy('start_date')
            ->paginate(12)
            ->withQueryString();

        return view('public.programs.index', [
            'programs' => $programs,
            'departments' => Department::query()
                ->where('is_published', true)
                ->when($period, fn (Builder $q) => $q->where('management_period_id', $period->id))
                ->orderBy('sort_order')
                ->get(),
            'statuses' => ['planned' => 'Direncanakan', 'running' => 'Berjalan', 'finished' => 'Selesai', 'postponed' => 'Ditunda'],
        ]);
    }

    public function show(Program $program)
    {
        abort_unless($program->is_published, 404);

        $program->load(['department', 'division', 'pic', 'period', 'events' => fn ($q) => $q->where('is_published', true)->orderByDesc('start_at')->take(4)]);

        return view('public.programs.show', [
            'program' => $program,
            'related' => Program::query()
                ->where('is_published', true)
                ->whereKeyNot($program->getKey())
                ->when($program->department_id, fn (Builder $q) => $q->where('department_id', $program->department_id))
                ->orderByDesc('start_date')
                ->take(3)
                ->get(),
        ]);
    }
}
