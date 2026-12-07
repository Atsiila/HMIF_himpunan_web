<?php

namespace App\Support;

/**
 * Satu sumber kebenaran untuk label & warna status.
 *
 * Dipakai komponen <x-status-badge /> di layar dan oleh laporan (PDF/Excel) supaya
 * nilai enum seperti 'income' tidak tampil mentah di hasil ekspor.
 */
class StatusLabel
{
    /** @var array<string, array{0: string, 1: string}> */
    public const MAP = [
        // anggota & pengguna
        'aktif' => ['Aktif', 'success'],
        'upcoming' => ['Akan Datang', 'info'],
        'non_aktif' => ['Non Aktif', 'secondary'],
        'cuti' => ['Cuti', 'warning'],
        'alumni' => ['Alumni', 'info'],
        // periode
        'draft' => ['Draft', 'secondary'],
        'active' => ['Aktif', 'success'],
        'archived' => ['Arsip', 'info'],
        // surat/agenda internal
        'processed' => ['Diproses', 'primary'],
        // program / kegiatan
        'planned' => ['Direncanakan', 'info'],
        'running' => ['Berjalan', 'success'],
        'ongoing' => ['Berjalan', 'primary'],
        'in_progress' => ['Berjalan', 'primary'],
        'postponed' => ['Ditunda', 'warning'],
        'finished' => ['Selesai', 'success'],
        'completed' => ['Selesai', 'success'],
        'done' => ['Selesai', 'success'],
        'canceled' => ['Dibatalkan', 'danger'],
        'cancelled' => ['Dibatalkan', 'danger'],
        'posted' => ['Publik', 'success'],
        'published' => ['Publik', 'success'],
        // tugas kanban
        'todo' => ['Akan Dikerjakan', 'secondary'],
        'invited' => ['Diundang', 'secondary'],
        'review' => ['Periksa', 'warning'],
        'pending' => ['Menunggu', 'warning'],
        'confirmed' => ['Terkonfirmasi', 'primary'],
        'attended' => ['Hadir', 'success'],
        'absent' => ['Tidak Hadir', 'danger'],
        'rejected' => ['Ditolak', 'danger'],
        'approved' => ['Disetujui', 'success'],
        'sent' => ['Terkirim', 'success'],
        'disposed' => ['Didisposisi', 'primary'],
        'read' => ['Dibaca', 'info'],
        'new' => ['Baru', 'primary'],
        'responded' => ['Ditanggapi', 'success'],
        'closed' => ['Ditutup', 'secondary'],
        'reply' => ['Dibalas', 'success'],
        'replied' => ['Dibalas', 'success'],
        // keuangan
        'income' => ['Pemasukan', 'success'],
        'expense' => ['Pengeluaran', 'danger'],
        'paid' => ['Lunas', 'success'],
        'unpaid' => ['Belum Bayar', 'danger'],
        'partial' => ['Sebagian', 'warning'],
        // inventaris
        'borrowed' => ['Dipinjam', 'warning'],
        'returned' => ['Dikembalikan', 'success'],
        'overdue' => ['Terlambat', 'danger'],
        'lost' => ['Hilang', 'danger'],
        'hilang' => ['Hilang', 'danger'],
        'good' => ['Baik', 'success'],
        'fair' => ['Cukup', 'warning'],
        'broken' => ['Rusak', 'danger'],
        'baik' => ['Baik', 'success'],
        'rusak_ringan' => ['Rusak Ringan', 'warning'],
        'rusak_berat' => ['Rusak Berat', 'danger'],
    ];

    public static function text(?string $status): string
    {
        [$text] = self::pair($status);

        return $text;
    }

    public static function tone(?string $status): string
    {
        [, $tone] = self::pair($status);

        return $tone;
    }

    /** @return array{0: string, 1: string} */
    private static function pair(?string $status): array
    {
        if ($status !== null && isset(self::MAP[$status])) {
            return self::MAP[$status];
        }

        return [ucfirst(str_replace('_', ' ', (string) $status)), 'secondary'];
    }
}
