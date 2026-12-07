<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ManagementPeriod;
use App\Models\Member;
use App\Models\OrganizationMilestone;
use App\Models\OrganizationStatement;
use App\Models\Program;

class ProfileController extends Controller
{
    public function index()
    {
        $period = ManagementPeriod::current();

        $statements = OrganizationStatement::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('type');

        return view('public.profile', [
            'history' => (string) setting('about_history', ''),
            'visi' => $statements->get('visi', collect()),
            'misi' => $statements->get('misi', collect()),
            'tujuan' => $statements->get('tujuan', collect()),
            'nilai' => $statements->get('nilai', collect()),
            'milestones' => OrganizationMilestone::query()
                ->where('is_published', true)
                ->orderBy('year')
                ->orderBy('sort_order')
                ->get()
                ->groupBy('year'),
            'periods' => ManagementPeriod::query()->orderByDesc('year_start')->get(),
            'members' => Member::query()->whereIn('status', ['aktif', 'alumni'])->count(),
            'programs' => Program::query()->where('is_published', true)->count(),
        ]);
    }
}
