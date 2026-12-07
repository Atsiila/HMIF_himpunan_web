<?php

namespace App\Exports;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Ekspor (dan template header) data anggota.
 * Baris diambil dari query yang sudah difilter di MemberController supaya hasil
 * unduhan konsisten dengan hasil pencarian di layar.
 */
class AnggotaExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /** Kolom yang juga dipakai sebagai header template impor. */
    public const HEADINGS = [
        'NIM',
        'Nama Lengkap',
        'Program Studi',
        'Angkatan',
        'Email',
        'Telepon',
        'Alamat',
        'Status',
        'Jenis Kelamin',
        'Tanggal Bergabung',
        'Catatan',
    ];

    /** @param Builder<Member>|null $query */
    public function __construct(private ?Builder $query = null) {}

    /** @return Builder<Member> */
    public function query(): Builder
    {
        return $this->query ?? Member::query()
            ->with('assignments.position')
            ->orderBy('batch')
            ->orderBy('full_name');
    }

    /** @return list<string> */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    /**
     * @param  Member  $member
     * @return list<string|null>
     */
    public function map($member): array
    {
        return [
            $member->nim,
            $member->full_name,
            $member->study_program,
            $member->batch,
            $member->email,
            $member->phone,
            $member->address,
            $member->status,
            $member->gender ? ($member->gender === 'L' ? 'Laki-laki' : 'Perempuan') : null,
            $member->joined_at?->format('Y-m-d'),
            $member->notes,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);

        return [];
    }
}
