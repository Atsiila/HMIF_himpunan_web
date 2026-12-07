<?php

namespace App\Exports;

use App\Support\StatusLabel;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Satu kelas Excel generik untuk semua layar laporan.
 *
 * Menerima hasil App\Support\ReportData (['title','columns','rows',...]) sehingga
 * layar HTML, PDF, dan Excel membaca data dari sumber yang sama — tanpa satu
 * kelas export per jenis laporan.
 */
class GenericTableExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  array{title?:string, columns?:array, rows?:array, meta?:array}  $report
     */
    public function __construct(private array $report) {}

    public function headings(): array
    {
        return array_map(
            fn (array $column) => (string) ($column['label'] ?? $column['key'] ?? ''),
            $this->report['columns'] ?? []
        );
    }

    /** @return array<int, array<int, string|float|int|null>> */
    public function array(): array
    {
        $columns = $this->report['columns'] ?? [];
        $keys = array_map(fn (array $column) => $column['key'], $columns);

        // Kolom badge dikirim sebagai label Bahasa Indonesia; angka tetap angka
        // supaya sheet hasil ekspor masih bisa dihitung/dipilah di Excel.
        $isBadge = array_map(fn (array $column) => ($column['type'] ?? '') === 'badge', $columns);

        $rows = array_map(function (array $row) use ($keys, $isBadge) {
            return array_map(function (string $key, int $index) use ($row, $isBadge) {
                $value = $row[$key] ?? null;

                if ($isBadge[$index] ?? false) {
                    return $value === null || $value === '' ? '-' : StatusLabel::text((string) $value);
                }

                if (is_bool($value)) {
                    return $value ? 'Ya' : 'Tidak';
                }

                return $value;
            }, $keys, array_keys($keys));
        }, $this->report['rows'] ?? []);

        // Ringkasan (meta) ditempel di bawah tabel supaya satu berkas tetap informatif.
        $meta = $this->report['meta'] ?? [];

        if ($meta) {
            $rows[] = array_fill(0, max(1, count($keys)), null);

            foreach ($meta as $item) {
                $line = array_fill(0, max(1, count($keys)), null);
                $line[0] = (string) ($item['label'] ?? '');

                if (count($line) > 1) {
                    $line[1] = (string) ($item['value'] ?? '');
                }

                $rows[] = $line;
            }
        }

        return $rows;
    }

    public function title(): string
    {
        return Str::limit(Str::replace(['/', '\\', '?', '*', '[', ']'], '-', (string) ($this->report['title'] ?? 'Laporan')), 31, '');
    }
}
