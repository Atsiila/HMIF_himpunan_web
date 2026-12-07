<?php

namespace App\Support;

/**
 * Single source of truth for every permission in the HMIF Management System.
 * Slug convention: {module}.{action}. Consumed by the seeder, the Gate, and the
 * admin role-editor UI so the three can never drift apart.
 */
class Permissions
{
    public const MODULES = [
        'Dashboard' => [
            'dashboard.view' => 'Melihat dashboard',
        ],
        'Anggota' => [
            'members.view' => 'Melihat data anggota',
            'members.create' => 'Menambah anggota',
            'members.update' => 'Mengubah anggota',
            'members.delete' => 'Menghapus anggota',
            'members.export' => 'Import/ekspor anggota',
        ],
        'Kepengurusan' => [
            'management.view' => 'Melihat kepengurusan',
            'management.manage' => 'Kelola periode & jabatan',
            'management.archive' => 'Mengarsipkan periode',
        ],
        'Departemen' => [
            'departments.view' => 'Melihat departemen/divisi',
            'departments.manage' => 'Kelola departemen/divisi',
        ],
        'Program Kerja' => [
            'programs.view' => 'Melihat program kerja',
            'programs.manage' => 'Kelola program kerja',
            'programs.report' => 'Menyusun laporan program',
        ],
        'Tugas' => [
            'tasks.view' => 'Melihat tugas',
            'tasks.manage' => 'Kelola tugas',
        ],
        'Surat' => [
            'letters.view' => 'Melihat surat',
            'letters.manage' => 'Kelola surat masuk/keluar',
            'letters.disposition' => 'Memberi disposisi',
        ],
        'Keuangan' => [
            'finance.view' => 'Melihat laporan keuangan',
            'finance.manage' => 'Mencatat transaksi',
            'finance.approve' => 'Menyetujui transaksi',
            'finance.dues' => 'Kelola iuran anggota',
        ],
        'Kegiatan' => [
            'events.view' => 'Melihat kegiatan',
            'events.manage' => 'Kelola kegiatan',
            'events.attendance' => 'Kelola absensi & peserta',
        ],
        'Rapat' => [
            'meetings.view' => 'Melihat rapat',
            'meetings.manage' => 'Kelola rapat & notulen',
        ],
        'Inventaris' => [
            'inventory.view' => 'Melihat inventaris',
            'inventory.manage' => 'Kelola inventaris & peminjaman',
        ],
        'Aspirasi' => [
            'aspirations.view' => 'Melihat aspirasi',
            'aspirations.respond' => 'Menanggapi aspirasi',
        ],
        'Pengumuman' => [
            'announcements.view' => 'Melihat pengumuman',
            'announcements.manage' => 'Kelola pengumuman',
        ],
        'Konten Publik' => [
            'content.view' => 'Melihat konten publik',
            'content.manage' => 'Kelola berita, galeri, prestasi',
            'content.contact' => 'Membalas pesan masuk',
        ],
        'Laporan' => [
            'reports.view' => 'Melihat laporan',
            'reports.export' => 'Ekspor PDF/Excel',
        ],
        'Sistem' => [
            'settings.manage' => 'Pengaturan website',
            'users.manage' => 'Kelola akun & role',
            'logs.view' => 'Melihat audit log',
        ],
    ];

    /** @return array<int, string> every permission slug */
    public static function all(): array
    {
        $slugs = [];
        foreach (self::MODULES as $permissions) {
            foreach (array_keys($permissions) as $slug) {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }

    /** Default permission set per role code, used when seeding and as the reset baseline. */
    public const ROLE_DEFAULTS = [
        'super-admin' => ['*'],
        'ketua-umum' => [
            'dashboard.view', 'members.view', 'members.create', 'members.update',
            'management.view', 'management.manage', 'departments.view', 'departments.manage',
            'programs.view', 'programs.manage', 'programs.report', 'tasks.view', 'tasks.manage',
            'letters.view', 'letters.manage', 'letters.disposition',
            'finance.view', 'finance.approve', 'events.view', 'events.manage', 'events.attendance',
            'meetings.view', 'meetings.manage', 'inventory.view', 'aspirations.view', 'aspirations.respond',
            'announcements.view', 'announcements.manage', 'content.view', 'content.manage', 'content.contact',
            'reports.view', 'reports.export', 'logs.view',
        ],
        'wakil-ketua' => [
            'dashboard.view', 'members.view', 'management.view', 'departments.view', 'departments.manage',
            'programs.view', 'programs.manage', 'tasks.view', 'tasks.manage', 'letters.view',
            'events.view', 'events.manage', 'events.attendance', 'meetings.view', 'meetings.manage',
            'inventory.view', 'aspirations.view', 'aspirations.respond', 'announcements.view',
            'announcements.manage', 'content.view', 'reports.view', 'reports.export',
        ],
        'sekretaris' => [
            'dashboard.view', 'members.view', 'management.view', 'departments.view',
            'programs.view', 'tasks.view', 'tasks.manage',
            'letters.view', 'letters.manage', 'letters.disposition',
            'events.view', 'events.manage', 'meetings.view', 'meetings.manage',
            'inventory.view', 'inventory.manage', 'announcements.view', 'announcements.manage',
            'content.view', 'reports.view', 'reports.export',
        ],
        'bendahara' => [
            'dashboard.view', 'members.view', 'programs.view',
            'finance.view', 'finance.manage', 'finance.approve', 'finance.dues',
            'events.view', 'inventory.view', 'reports.view', 'reports.export',
        ],
        'kepala-departemen' => [
            'dashboard.view', 'members.view', 'departments.view', 'programs.view', 'programs.manage',
            'programs.report', 'tasks.view', 'tasks.manage', 'letters.view', 'events.view', 'events.manage',
            'events.attendance', 'meetings.view', 'meetings.manage', 'inventory.view',
            'aspirations.view', 'announcements.view', 'content.view', 'reports.view',
        ],
        'kepala-divisi' => [
            'dashboard.view', 'members.view', 'departments.view', 'programs.view',
            'tasks.view', 'tasks.manage', 'events.view', 'meetings.view', 'content.view',
        ],
        'pengurus' => [
            'dashboard.view', 'members.view', 'departments.view', 'programs.view',
            'tasks.view', 'tasks.manage', 'events.view', 'meetings.view',
            'announcements.view', 'content.view',
        ],
        'anggota' => [
            'dashboard.view', 'tasks.view', 'events.view', 'announcements.view', 'aspirations.view',
            'meetings.view',
        ],
        'alumni' => [
            'dashboard.view', 'events.view', 'announcements.view',
        ],
    ];
}
