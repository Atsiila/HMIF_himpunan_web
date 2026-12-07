<?php

namespace Tests\Unit;

use App\Support\StatusLabel;
use PHPUnit\Framework\TestCase;

class StatusLabelTest extends TestCase
{
    /** Semua nilai enum status yang benar-benar dipakai kolom `status` di migration. */
    private const DB_STATUSES = [
        'aktif', 'cuti', 'non_aktif', 'alumni',
        'draft', 'active', 'archived',
        'pending', 'approved', 'rejected', 'sent',
        'published',
        'invited', 'confirmed', 'attended', 'absent', 'canceled',
        'new', 'read', 'replied', 'disposed', 'processed',
        'planned', 'running', 'ongoing', 'finished', 'postponed',
        'todo', 'in_progress', 'review', 'done',
        'borrowed', 'returned', 'overdue', 'lost',
        'unpaid', 'partial', 'paid',
        'income', 'expense',
    ];

    /** Kata bahasa Inggris yang tidak boleh muncul sebagai label status di UI. */
    private const ENGLISH_LABELS = [
        'Active', 'Archived', 'Processed', 'Completed', 'Pending', 'Todo', 'To Do', 'Review', 'Done',
        'New', 'Read', 'Sent', 'Approved', 'Rejected', 'Replied', 'Disposed', 'Closed', 'Invited',
        'Confirmed', 'Attended', 'Absent', 'Canceled', 'Cancelled', 'Planned', 'Running', 'Ongoing',
        'Finished', 'Postponed', 'Borrowed', 'Returned', 'Overdue', 'Lost', 'Paid', 'Unpaid', 'Partial',
        'Income', 'Expense', 'Published', 'Drafted', 'Upcoming', 'Cutted', 'Alumni Status',
    ];

    public static function test_every_database_status_has_an_indonesian_label(): void
    {
        foreach (self::DB_STATUSES as $status) {
            $label = StatusLabel::text($status);

            self::assertNotSame('', $label, "Status '{$status}' tampil kosong.");
            self::assertNotSame($status, $label, "Status '{$status}' masih tampil mentah sebagai kode enum.");
            self::assertNotContains($label, self::ENGLISH_LABELS, "Status '{$status}' masih memakai label bahasa Inggris.");
        }
    }

    public static function test_every_map_entry_uses_a_bootstrap_tone(): void
    {
        $tones = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'];

        foreach (StatusLabel::MAP as $status => [$text, $tone]) {
            self::assertNotSame('', $text, "Status '{$status}' punya label kosong.");
            self::assertContains($tone, $tones, "Tone '{$tone}' untuk status '{$status}' tidak dikenal Bootstrap.");
        }
    }

    public static function test_kanban_columns_have_indonesian_labels(): void
    {
        self::assertSame('Akan Dikerjakan', StatusLabel::text('todo'));
        self::assertSame('Berjalan', StatusLabel::text('in_progress'));
        self::assertSame('Periksa', StatusLabel::text('review'));
        self::assertSame('Selesai', StatusLabel::text('done'));
    }

    public static function test_unknown_status_falls_back_to_a_readable_label(): void
    {
        self::assertSame('Triwulan sekali', StatusLabel::text('triwulan_sekali'));
        self::assertSame('secondary', StatusLabel::tone('triwulan_sekali'));
    }

    public static function test_null_status_does_not_break_the_badge(): void
    {
        self::assertSame('', StatusLabel::text(null));
        self::assertSame('secondary', StatusLabel::tone(null));
    }
}
