---
title: "Laporan Audit Keamanan HMIF_himpunan (Tahap 1)"
tags:
  - report
  - security-audit
  - auto-brain
type: report
status: completed
created: 2026-12-02
project: "[[HMIF_himpunan]]"
---

# Laporan Audit Keamanan — [[HMIF_himpunan]] (Tahap 1)

> [!ABSTRACT] Ringkasan Eksekutif
> Audit keamanan menyeluruh pada **[[HMIF_himpunan]]** (Laravel 12, PHP 8.2+, MySQL, Vite) dilakukan terhadap website publik (`/`) dan HMIF Management System (`/admin`, `/member`) mencakup autentikasi, otorisasi, validasi input, unggah berkas, impor/ekspor, privasi data, konfigurasi, dependensi, dan logika bisnis.
> Secara arsitektural, aplikasi sudah menerapkan banyak praktik baik (RBAC berbasis permission slug, sanitasi HTML konservatif, penyimpanan bukti keuangan & surat di disk `local`, HMAC pada QR absensi, serta `enable_remote = false` pada DomPDF).
> Namun, ditemukan **2 temuan Critical** dan **5 temuan High** yang berdampak langsung pada kerahasiaan data internal dan integritas hak akses—terutama pemberian permission panel admin (`aspirations.view`, `meetings.view`, `tasks.view`, `announcements.view`, `events.view`) secara default ke role `anggota`/`alumni`, celah eskalasi hak akses pada manajemen user/role, Formula Injection pada ekspor Excel, potensi XSS lewat unggahan SVG & `site_name`, serta 5 advisory keamanan pada dependensi `symfony/*`.
>
> **Skor Risiko Keseluruhan: TINGGI (High)** — belum layak go-live produksi sebelum temuan Critical dan High diperbaiki.

## Ringkasan Temuan Utama

Lihat laporan lengkap pada respons chat terkait atau rujuk daftar temuan berikut yang ditautkan ke [[OBSIDIAN_DOC]]:

- **AUD-01 (Critical — Otorisasi)**: Role `anggota` & `alumni` memiliki permission panel admin (`aspirations.view`, `meetings.view`, `tasks.view`, `announcements.view`, `events.view`) di `app/Support/Permissions.php:150-156` dan `/admin` tanpa middleware permission di `routes/admin.php:41`.
- **AUD-02 (Critical — Otorisasi / Privilege Escalation)**: Pemegang `users.manage` (non-Super Admin) dapat menaikkan hak akses ke `super-admin` atau mengubah akun/role Super Admin (`app/Http/Controllers/Admin/UserController.php:65-158`, `app/Http/Controllers/Admin/RolePermissionController.php:109-134`).
- **AUD-03 (High — Upload & XSS)**: Unggahan `.svg` diizinkan pada preset `image` (termasuk avatar user biasa di `ProfileController::update`) dan sanitizer SVG di `app/Services/FileStorage.php:53-97` belum memblokir tag `<style>` serta disajikan same-origin di `public/storage`.
- **AUD-04 (High — Import/Export)**: Formula Injection (CSV/Excel Injection) pada `app/Exports/AnggotaExport.php:58-73` dan `app/Exports/GenericTableExport.php:44-58`.
- **AUD-05 (High — Storage & Privasi)**: Lampiran pengumuman internal disimpan di disk `public` (`app/Http/Controllers/Admin/AnnouncementController.php:91,141`) sehingga bisa diakses publik tanpa autentikasi.
- **AUD-06 (High — Dependensi)**: `composer audit` menemukan 5 CVE pada `symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing`.
- **AUD-07 (High — Autentikasi & Seeder)**: Password default `'password'` di `SuperAdminSeeder.php:17` dan 9 akun demo di `DemoDataSeeder.php:1008-1032`; tanpa kebijakan kompleksitas password & rate limit per-email.
- **AUD-08 s/d AUD-17 (Medium/Low)**: XSS `site_name` di `profile.blade.php:7`, eksposur NIM di `org-node.blade.php:12` & over-fetching kolom `Member`/`EventRegistration`, `member_id` tersimpan pada aspirasi anonim, ketiadaan Security Headers, `DB::transaction` + locking yang belum lengkap (`FinanceController::recordDue`, `ManagementController::assign`, `PeriodController::activatePeriod`, `EventController::register`), penyalahgunaan permission `members.export` untuk impor, dan edit/unassign pada periode arsip.
