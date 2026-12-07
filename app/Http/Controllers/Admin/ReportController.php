<?php

namespace App\Http\Controllers\Admin;

use App\Exports\GenericTableExport;
use App\Http\Controllers\Controller;
use App\Models\ManagementPeriod;
use App\Models\PositionAssignment;
use App\Support\ReportData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Modul Laporan. Delapan layar laporan + ekspor PDF/Excel.
 *
 * Semua data dibaca lewat App\Support\ReportData supaya layar HTML, berkas PDF,
 * dan berkas Excel selalu menampilkan angka yang sama.
 */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $cards = [];

        foreach (ReportData::TYPES as $slug => $meta) {
            if ($meta['permission'] && ! $user->hasPermission($meta['permission'])) {
                continue;
            }

            $cards[] = [
                'slug' => $slug,
                'title' => $meta['title'],
                'icon' => $meta['icon'],
                'route' => ReportData::screenRoute($slug),
                'can_export' => $user->hasPermission('reports.export'),
            ];
        }

        return view('admin.reports.index', [
            'cards' => $cards,
            'period' => ReportData::resolvePeriod($request),
            'canExport' => $user->hasPermission('reports.export'),
        ]);
    }

    // ---------------------------------------------------------------- 8 layar laporan

    public function members(Request $request)
    {
        return $this->screen('anggota', $request);
    }

    public function management(Request $request)
    {
        return $this->screen('pengurus', $request);
    }

    public function programs(Request $request)
    {
        return $this->screen('program-kerja', $request);
    }

    public function events(Request $request)
    {
        return $this->screen('kegiatan', $request);
    }

    public function attendance(Request $request)
    {
        return $this->screen('absensi', $request);
    }

    /**
     * Laporan keuangan. Rutenya sudah dijaga permission:finance.view;
     * pemeriksaan ulang di sini supaya ekspor juga tidak pernah lolos.
     */
    public function finance(Request $request)
    {
        $this->guardFinance($request);

        return $this->screen('keuangan', $request);
    }

    public function letters(Request $request)
    {
        return $this->screen('surat', $request);
    }

    public function inventory(Request $request)
    {
        return $this->screen('inventaris', $request);
    }

    // ---------------------------------------------------------------- Ekspor

    public function pdf(Request $request, string $type)
    {
        $this->guardType($request, $type);

        $report = ReportData::build($type, $request);

        $pdf = Pdf::loadView('reports.show', [
            'report' => $report,
            'type' => $type,
            'generatedAt' => now(),
            'user' => $request->user(),
            'signers' => $this->signers(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($this->filename($report['title'] ?? 'laporan') . '.pdf');
    }

    public function excel(Request $request, string $type)
    {
        $this->guardType($request, $type);

        $report = ReportData::build($type, $request);

        return Excel::download(new GenericTableExport($report), $this->filename($report['title'] ?? 'laporan') . '.xlsx');
    }

    // ---------------------------------------------------------------- Helper privat

    /** Render layar HTML dari struktur ReportData yang sama. */
    private function screen(string $type, Request $request)
    {
        return view('admin.reports.show', [
            'type' => $type,
            'report' => ReportData::build($type, $request),
            'canExport' => $request->user()->hasPermission('reports.export'),
            'periodOptions' => ManagementPeriod::query()->orderByDesc('year_start')->pluck('name', 'id')->all(),
        ]);
    }

    private function guardType(Request $request, string $type): void
    {
        abort_unless(ReportData::exists($type), 404, 'Jenis laporan tidak dikenal.');

        $required = ReportData::requiredPermission($type);

        abort_unless(
            $required === null || $request->user()->hasPermission($required),
            403,
            'Anda tidak memiliki hak akses untuk laporan tersebut.'
        );
    }

    private function guardFinance(Request $request): void
    {
        abort_unless($request->user()->hasPermission('finance.view'), 403, 'Laporan keuangan khusus pemegang finance.view.');
    }

    /**
     * Nama pejabat untuk blok tanda tangan: pengisi jabatan bertier ketua/sekretaris
     * pada periode aktif. Bila kosong, view menampilkan garis isian manual.
     *
     * @return array<string, array{name:string, role:string}>
     */
    private function signers(): array
    {
        $period = ManagementPeriod::current();

        $found = [];

        foreach (['ketua' => 'Ketua Umum', 'sekretaris' => 'Sekretaris Umum'] as $tier => $label) {
            $assignment = PositionAssignment::query()
                ->with('member')
                ->whereNull('ended_at')
                ->when($period, fn ($query) => $query->where('management_period_id', $period->id))
                ->whereHas('position', fn ($query) => $query->where('tier', $tier))
                ->orderBy('position_id')
                ->first();

            if ($assignment?->member) {
                $found[$tier] = [
                    'name' => $assignment->member->full_name,
                    'role' => $assignment->position?->name ?? $label,
                ];
            }
        }

        return $found;
    }

    private function filename(string $title): string
    {
        return 'laporan-' . Str::slug($title) . '-' . now()->format('Ymd-His');
    }
}
