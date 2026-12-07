<?php

namespace App\Services;

use App\Models\LetterSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Nomor surat otomatis dengan urutan yang aman untuk akses paralel.
 */
class LetterNumberService
{
    private const ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Format: HMIF/001/XI/PDIC/2026
     */
    public function next(string $categoryCode, ?CarbonInterface $date = null): string
    {
        $date = $date ? $date->copy() : now();
        $periodKey = $date->format('Y') . '-' . $categoryCode;

        $number = DB::transaction(function () use ($periodKey) {
            $sequence = LetterSequence::query()
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = new LetterSequence(['period_key' => $periodKey, 'last_number' => 0]);
            }

            $sequence->last_number = $sequence->last_number + 1;
            $sequence->save();

            return $sequence->last_number;
        });

        return implode('/', [
            strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) setting('letter_prefix', 'HMIF')) ?: 'HMIF'),
            str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            self::ROMAN[$date->month - 1],
            strtoupper($categoryCode),
            $date->format('Y'),
        ]);
    }
}
