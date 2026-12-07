<?php

namespace Tests\Unit;

use App\Support\ReportData;
use PHPUnit\Framework\TestCase;

class ReportCellRenderingTest extends TestCase
{
    public static function test_money_is_rendered_as_rupiah_without_decimal_noise(): void
    {
        self::assertSame('Rp1.500.000', ReportData::render(['type' => 'money'], 1500000));
        self::assertSame('Rp0', ReportData::render(['type' => 'money'], 0));
        self::assertSame('Rp25.750', ReportData::render(['type' => 'money'], '25750'));
    }

    public static function test_percent_drops_trailing_zeros(): void
    {
        self::assertSame('62,6%', ReportData::render(['type' => 'percent'], 62.55));
        self::assertSame('60%', ReportData::render(['type' => 'percent'], 60.0));
        self::assertSame('0%', ReportData::render(['type' => 'percent'], 0));
    }

    public static function test_number_uses_thousand_separators_and_a_dash_for_null(): void
    {
        self::assertSame('1.234', ReportData::render(['type' => 'number'], 1234));
        self::assertSame('-', ReportData::render(['type' => 'number'], null));
    }

    public static function test_badge_is_translated_and_empty_values_become_a_dash(): void
    {
        self::assertSame('Pemasukan', ReportData::render(['type' => 'badge'], 'income'));
        self::assertSame('Selesai', ReportData::render(['type' => 'badge'], 'done'));
        self::assertSame('-', ReportData::render(['type' => 'badge'], null));
        self::assertSame('-', ReportData::render(['type' => 'badge'], ''));
    }

    public static function test_text_keeps_zero_and_replaces_empty_values_with_a_dash(): void
    {
        self::assertSame('0', ReportData::render(['type' => 'text'], 0));
        self::assertSame('Angga', ReportData::render(['type' => 'text'], 'Angga'));
        self::assertSame('-', ReportData::render(['type' => 'text'], null));
        self::assertSame('-', ReportData::render(['type' => 'text'], ''));
    }

    public static function test_a_column_without_a_type_uses_the_text_renderer(): void
    {
        self::assertSame('INV-001', ReportData::render(['label' => 'Kode'], 'INV-001'));
    }

    public static function test_the_eight_report_types_declared_in_the_menu_all_resolve(): void
    {
        foreach (['anggota', 'pengurus', 'program-kerja', 'kegiatan', 'absensi', 'keuangan', 'surat', 'inventaris'] as $type) {
            self::assertTrue(ReportData::exists($type), "Tipe laporan '{$type}' tidak terdaftar.");
            self::assertStringStartsWith('admin.reports.', ReportData::screenRoute($type));
            self::assertStringStartsWith('bi-', ReportData::icon($type));
        }

        self::assertFalse(ReportData::exists('tidak-ada'));
        self::assertCount(8, ReportData::slugs());
    }

    public static function test_only_the_finance_report_needs_an_extra_permission(): void
    {
        self::assertSame('finance.view', ReportData::requiredPermission('keuangan'));

        foreach (ReportData::slugs() as $type) {
            if ($type === 'keuangan') {
                continue;
            }

            self::assertNull(ReportData::requiredPermission($type), "Laporan '{$type}' menambah permission khusus.");
        }
    }

    public static function test_period_labels_are_indonesian(): void
    {
        self::assertSame('Seluruh periode', ReportData::periodLabel(null, null));
        self::assertSame('Tahun 2025', ReportData::periodLabel(2025, null));
        self::assertSame('November 2025', ReportData::periodLabel(2025, 11));
        self::assertSame('Nov', ReportData::monthLabel(11));
        self::assertSame('Jan', ReportData::monthLabel(1));
    }

    public static function test_months_are_named_in_indonesian(): void
    {
        self::assertSame('Januari', ReportData::MONTHS[1]);
        self::assertSame('Desember', ReportData::MONTHS[12]);
        self::assertCount(12, ReportData::MONTHS);
    }
}
