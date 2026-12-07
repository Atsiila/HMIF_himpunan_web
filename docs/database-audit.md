---
title: "Audit Database & Skema HMIF (Tahap 1)"
tags:
  - report
  - database
  - audit
  - auto-brain
type: report
status: completed
created: 2026-12-07
project: "[[HMIF_himpunan]]"
---

# Audit Database `hmif` — Tahap 1

> [!ABSTRACT] Ringkasan Eksekutif
> Database `hmif` saat ini memiliki **65 tabel** (`57` tabel domain aplikasi + `8` tabel internal framework Laravel). Seluruh fitur aplikasi berjalan normal dan tidak ada tabel domain yang rusak, namun tampilan phpMyAdmin Designer terlihat penuh sesak karena:
> 1. **8 tabel framework Laravel** (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `migrations`) ikut tampil di Designer.
> 2. **1 tabel benar-benar tidak terpakai** (`upload_media`, 0 baris, tidak pernah dipanggil di controller/view/seeder/route).
> 3. **Beberapa tabel lampiran/dokumen memiliki struktur identik** (`meeting_attachments`, `task_attachments`, `program_documents`) yang dapat disederhanakan menjadi 1 tabel polymorphic `attachments`.
> 4. **Pivot `permission_role` memiliki `id` auto-increment yang membengkak** (`361..538` untuk 178 baris) karena `RolePermissionSeeder` menjalankan `delete()` lalu `insert()` setiap kali dijalankan.

> [!NOTE] Status Persiapan (Prasyarat Aman)
> - Backup penuh database telah dibuat di `backup_hmif_sebelum.sql` (`256.316 bytes`).
> - Branch Git baru `refactor/database-cleanup` telah dibuat dari baseline `main`.
> - **Belum ada perubahan skema atau data** pada Tahap 1 ini (read-only audit).

---

## 1. Inventaris Lengkap 65 Tabel

Keterangan kolom **Dipakai di Mana**:
- **M** = Model di `app/Models`, **C** = Controller, **S** = Service/Export/Import, **V** = Blade View, **Sd** = Seeder, **T** = Test, **R** = Relasi model induk.
- **Baris** = jumlah baris aktual (`SELECT COUNT(*)`) saat audit.

| No | Nama Tabel | Baris | Model | Dipakai di Mana | FK Masuk / Keluar | Rekomendasi | Risiko |
|---:|---|---:|---|---|---|---|---|
| 1 | `achievement_categories` | 4 | `AchievementCategory` | C, T | - / - (dihubungkan via string `achievements.category`) | **Pertahankan** (tambah FK/kolom `achievement_category_id` di Tahap 4) | Rendah |
| 2 | `achievements` | 5 | `Achievement` | M, C, V, Sd, T | - / `member_id`, `department_id` | **Pertahankan** | Rendah |
| 3 | `activity_logs` | 214 | `ActivityLog` | M, C, V | - / `user_id` (`subject_id` polymorphic tanpa FK) | **Pertahankan** | Rendah |
| 4 | `announcement_reads` | 0 | `AnnouncementRead` | M, C | - / `announcement_id`, `user_id` | **Pertahankan** (tabel pivot read-receipt pengumuman) | Rendah |
| 5 | `announcements` | 4 | `Announcement` | M, C, V, Sd, T | `announcement_reads` / `department_id`, `division_id`, `created_by` | **Pertahankan** | Rendah |
| 6 | `article_categories` | 4 | `ArticleCategory` | M, C, Sd | `articles` / - | **Pertahankan** | Rendah |
| 7 | `articles` | 7 | `Article` | M, C, V, Sd, T | - / `article_category_id`, `author_id` | **Pertahankan** | Rendah |
| 8 | `aspiration_responses` | 2 | `AspirationResponse` | M, R (`Aspiration::responses`) | - / `aspiration_id`, `user_id` | **Pertahankan** | Rendah |
| 9 | `aspirations` | 4 | `Aspiration` | M, C, V, Sd, T | `aspiration_responses` / `department_id`, `member_id` | **Pertahankan** | Rendah |
| 10 | `budget_realizations` | 0 | `BudgetRealization` | M, C | - / `budget_id`, `transaction_id` | **Pertahankan** (modul keuangan aktif, data masih kosong) | Rendah |
| 11 | `budgets` | 0 | `Budget` | M, C, V, Sd | `budget_realizations` / `management_period_id`, `department_id`, `program_id` | **Pertahankan** (modul RAB aktif) | Rendah |
| 12 | `cache` | 3 | - | Framework (`CACHE_STORE=database`), C, V, T | - / - | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 13 | `cache_locks` | 0 | - | Framework (`CACHE_STORE=database`) | - / - | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 14 | `contact_messages` | 4 | `ContactMessage` | M, C, Sd, T | - / `replied_by` | **Pertahankan** | Rendah |
| 15 | `departments` | 4 | `Department` | M, C, V, Sd, T | Banyak tabel (`divisions`, `positions`, `programs`, dll.) / `management_period_id`, `head_member_id` | **Pertahankan** | Rendah |
| 16 | `dispositions` | 1 | `Disposition` | M, C, V | - / `incoming_letter_id`, `from_user_id`, `department_id`, `to_member_id` | **Pertahankan** | Rendah |
| 17 | `divisions` | 0 | `Division` | M, C, V, Sd | `announcements`, `positions`, `programs` / `department_id`, `management_period_id`, `head_member_id` | **Pertahankan** (fitur sub-divisi aktif dipakai di relasi, saat ini 0 baris) | Rendah |
| 18 | `documents` | 4 | `Document` | M, C, V, Sd, T | - / `management_period_id`, `department_id`, `uploaded_by` | **Pertahankan** (modul Arsip Dokumen terpisah) | Rendah |
| 19 | `event_attendances` | 59 | `EventAttendance` | M, C, Sd | - / `event_id`, `event_registration_id`, `member_id`, `checked_in_by` | **Pertahankan** | Rendah |
| 20 | `event_registrations` | 168 | `EventRegistration` | M, C, Sd | `event_attendances` / `event_id`, `member_id` | **Pertahankan** | Rendah |
| 21 | `events` | 6 | `Event` | M, C, V, Sd | `event_registrations`, `event_attendances`, `gallery_albums`, `tasks` / `program_id`, `department_id`, `management_period_id`, `created_by` | **Pertahankan** | Rendah |
| 22 | `failed_jobs` | 0 | - | Framework (`QUEUE_CONNECTION=database`) | - / - | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 23 | `finance_categories` | 6 | `FinanceCategory` | M, C, Sd, T | `finance_transactions` / - | **Pertahankan** | Rendah |
| 24 | `finance_transactions` | 0 | `FinanceTransaction` | M, C, Sd, T | `budget_realizations` / `finance_category_id`, `management_period_id`, `department_id`, `program_id`, `submitted_by`, `approved_by` | **Pertahankan** | Rendah |
| 25 | `gallery_albums` | 5 | `GalleryAlbum` | M, C, V, Sd, T | `gallery_photos` / `event_id`, `created_by` | **Pertahankan** | Rendah |
| 26 | `gallery_photos` | 26 | `GalleryPhoto` | M, C, Sd | - / `gallery_album_id` | **Pertahankan** (punya `caption` & `sort_order` khusus galeri publik) | Rendah |
| 27 | `incoming_letters` | 3 | `IncomingLetter` | M, C, Sd | `dispositions` / `letter_category_id`, `created_by` | **Kandidat Gabung** ke `letters` (opsional, lihat Bagian 2) | Sedang |
| 28 | `inventory_items` | 6 | `InventoryItem` | M, C, Sd | `inventory_loans` / `department_id` | **Pertahankan** | Rendah |
| 29 | `inventory_loans` | 2 | `InventoryLoan` | M, C, Sd | - / `inventory_item_id`, `member_id`, `handled_by` | **Pertahankan** | Rendah |
| 30 | `job_batches` | 0 | - | Framework (`QUEUE_CONNECTION=database`) | - / - | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 31 | `jobs` | 0 | - | Framework (`QUEUE_CONNECTION=database`) | - / - | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 32 | `letter_categories` | 5 | `LetterCategory` | M, C, Sd | `incoming_letters`, `outgoing_letters` / - | **Pertahankan** | Rendah |
| 33 | `letter_sequences` | 2 | `LetterSequence` | M, S (`LetterNumberService`) | - / - | **Pertahankan** | Rendah |
| 34 | `management_periods` | 1 | `ManagementPeriod` | M, C, Sd, T | Banyak tabel / - | **Pertahankan** | Rendah |
| 35 | `meeting_attachments` | 0 | `MeetingAttachment` | M, C | - / `meeting_id` | **Gabung** ke tabel polymorphic `attachments` | Rendah |
| 36 | `meeting_minutes` | 3 | `MeetingMinute` | M, C, Sd | - / `meeting_id`, `note_taker` | **Pertahankan** | Rendah |
| 37 | `meeting_participants` | 0 | `MeetingParticipant` | M, C, Sd | - / `meeting_id`, `member_id` | **Pertahankan** | Rendah |
| 38 | `meetings` | 3 | `Meeting` | M, C, V, Sd | `meeting_attachments`, `meeting_minutes`, `meeting_participants` / `program_id`, `department_id`, `management_period_id`, `created_by` | **Pertahankan** | Rendah |
| 39 | `member_dues` | 0 | `MemberDue` | M, C, Sd | - / `member_id`, `management_period_id`, `verified_by` | **Pertahankan** | Rendah |
| 40 | `members` | 158 | `Member` | M, C, S, V, Sd, T | Banyak tabel / `user_id` | **Pertahankan** | Rendah |
| 41 | `migrations` | 13 | - | Framework (Laravel Migration) | - / - | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 42 | `notifications` | 39 | `Notification` | M, C, S, V | - / `user_id` | **Pertahankan** | Rendah |
| 43 | `organization_milestones` | 5 | `OrganizationMilestone` | M, C, V, Sd | - / - | **Pertahankan** | Rendah |
| 44 | `organization_statements` | 8 | `OrganizationStatement` | M, C, V, Sd | - / - | **Pertahankan** | Rendah |
| 45 | `outgoing_letters` | 2 | `OutgoingLetter` | M, C, Sd | - / `letter_category_id`, `program_id`, `signed_by`, `created_by` | **Kandidat Gabung** ke `letters` (opsional, lihat Bagian 2) | Sedang |
| 46 | `partnerships` | 1 | `Partnership` | M, C, V | - / - | **Pertahankan** | Rendah |
| 47 | `password_reset_tokens` | 0 | - | Framework (Auth Reset Password) | - / - | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 48 | `permission_role` | 178 | - (pivot) | Sd, relasi `Role`/`Permission` | - / `permission_id`, `role_id` | **Pertahankan & Perbaiki** (hapus `id` pakai composite PK, perbaiki seeder idempotent) | Rendah |
| 49 | `permissions` | 42 | `Permission` | M, C, S, V, Sd, T | `permission_role` / - | **Pertahankan** | Rendah |
| 50 | `position_assignments` | 5 | `PositionAssignment` | M, C, Sd, T | - / `position_id`, `member_id`, `management_period_id` | **Pertahankan** | Rendah |
| 51 | `position_tiers` | 9 | `PositionTier` | M, C | - / - (dihubungkan via string `positions.tier`) | **Pertahankan** (tambah relasi/FK jelas di Tahap 4) | Rendah |
| 52 | `positions` | 10 | `Position` | M, C, V, Sd, T | `position_assignments`, `positions` (`parent_id`) / `management_period_id`, `department_id`, `division_id`, `parent_id` | **Pertahankan** | Rendah |
| 53 | `program_documents` | 0 | `ProgramDocument` | M, C, Sd | - / `program_id`, `uploaded_by` | **Gabung** ke tabel polymorphic `attachments` | Rendah |
| 54 | `program_reports` | 0 | `ProgramReport` | M, C, Sd | - / `program_id`, `created_by` | **Pertahankan** (LPJ punya kolom `content` HTML/longtext panjang, bukan sekadar lampiran) | Rendah |
| 55 | `programs` | 0 | `Program` | M, C, S, V, Sd, T | Banyak tabel / `management_period_id`, `department_id`, `division_id`, `pic_member_id` | **Pertahankan** | Rendah |
| 56 | `role_user` | 10 | - (pivot) | C, relasi `User`/`Role` | - / `role_id`, `user_id` | **Pertahankan & Perbaiki** (pertimbangkan composite PK) | Rendah |
| 57 | `roles` | 10 | `Role` | M, C, S, V, Sd, T | `permission_role`, `role_user` / - | **Pertahankan** (audit keamanan & evaluasi pemisahan di Tahap 2) | Sedang |
| 58 | `sessions` | 5 | - | Framework (`SESSION_DRIVER=database`) | - / (`user_id` tanpa FK) | **Sembunyikan dari ERD** (jangan dihapus) | Aman |
| 59 | `settings` | 28 | `Setting` | M, C, V, Sd, T | - / - | **Pertahankan** | Rendah |
| 60 | `task_attachments` | 0 | `TaskAttachment` | M, C | - / `task_id`, `uploaded_by` | **Gabung** ke tabel polymorphic `attachments` | Rendah |
| 61 | `task_comments` | 0 | `TaskComment` | M, C | - / `task_id`, `user_id` | **Pertahankan** | Rendah |
| 62 | `task_logs` | 0 | `TaskLog` | M, C | - / `task_id`, `user_id` | **Pertahankan** | Rendah |
| 63 | `tasks` | 0 | `Task` | M, C, V, Sd | `task_attachments`, `task_comments`, `task_logs` / `program_id`, `event_id`, `department_id`, `management_period_id`, `assigned_to`, `created_by` | **Pertahankan** | Rendah |
| 64 | `upload_media` | 0 | `UploadMedium` | **TIDAK DIPAKAI DI KODE** (hanya ada di Model & Migration) | - / `uploaded_by` | **Hapus** (drop tabel & hapus model unused) | Sangat Rendah |
| 65 | `users` | 10 | `User` | M, C, S, V, Sd, T | Banyak tabel / - | **Pertahankan** | Rendah |

---

## 2. Analisis Kandidat Redundan & Penggabungan

### A. Kelompok Lampiran & Media
Perbandingan kolom saat ini:
- `meeting_attachments` (0 baris): `meeting_id`, `name`, `file_path`, `size`
- `task_attachments` (0 baris): `task_id`, `name`, `file_path`, `size`, `uploaded_by`
- `program_documents` (0 baris): `program_id`, `name`, `file_path`, `mime_type`, `size`, `uploaded_by`
- `upload_media` (0 baris): **tidak dipakai di mana pun** di controller, view, service, maupun seeder.
- `gallery_photos` (26 baris): `gallery_album_id`, `image_path`, `caption`, `sort_order` — khusus galeri publik dengan urutan & caption.
- `documents` (4 baris): arsip dokumen mandiri tingkat organisasi (`category`, `management_period_id`, `department_id`, `is_public`, `deleted_at`).

> [!RECOMMENDATION] Rekomendasi Kelompok Lampiran
> 1. **Hapus `upload_media`** (`-1` tabel, 0 baris, tidak dipakai sama sekali).
> 2. **Gabungkan `meeting_attachments`, `task_attachments`, dan `program_documents`** menjadi 1 tabel polymorphic `attachments` (`attachable_type`, `attachable_id`, `name`, `file_path`, `mime_type`, `size`, `uploaded_by`) (`-2` tabel).
> 3. **Pertahankan `gallery_photos` dan `documents`** karena struktur dan domain bisnisnya berbeda (galeri publik vs arsip dokumen resmi).

### B. Kelompok Surat (`incoming_letters` + `outgoing_letters`)
- `incoming_letters` (3 baris): `letter_number`, `reference_number`, `letter_category_id`, `sender`, `letter_date`, `received_date`, `subject`, `description`, `file_path`, `status` (`new, disposed, archived`), `created_by`, `deleted_at`. Direferensikan oleh `dispositions.incoming_letter_id`.
- `outgoing_letters` (2 baris): `letter_number`, `letter_category_id`, `recipient`, `letter_date`, `subject`, `body`, `file_path`, `program_id`, `status` (`draft, pending, approved, sent, archived`), `signed_by`, `created_by`, `deleted_at`.

> [!NOTE] Opsi Penggabungan Surat
> Kedua tabel berbagi ~70% kolom yang sama. Bisa digabung menjadi 1 tabel `letters` dengan kolom `direction` (`incoming` / `outgoing`) dan `correspondent` (`-1` tabel), **namun** `status` enum keduanya berbeda dan `dispositions` hanya berlaku untuk surat masuk.
> - **Rekomendasi**: Opsional digabung jika ingin memangkas jumlah tabel maksimal, atau **Pertahankan terpisah** bila ingin validasi status dan FK `dispositions` tetap ketat di level DB. Mohon keputusan Anda di persetujuan Tahap 1.

### C. Kelompok Pengumuman & Notifikasi (`announcements`, `announcement_reads`, `notifications`)
- `announcements` + `announcement_reads` adalah sistem **broadcast pengumuman** terstruktur (berdasarkan `audience`, `department_id`, `division_id`, `published_at`, `expires_at`) beserta tracking siapa yang sudah membaca (`announcement_reads`).
- `notifications` adalah **inbox notifikasi personal** per user untuk aksi sistem (`url`, `icon`, `type`, `read_at`).
- **Rekomendasi**: **Pertahankan** ketiganya karena tidak tumpang tindih secara fungsi.

### D. Tabel Bawaan Framework Laravel (8 Tabel)
Dari `.env`:
- `SESSION_DRIVER=database` → tabel `sessions` **aktif dipakai**.
- `QUEUE_CONNECTION=database` → tabel `jobs`, `job_batches`, `failed_jobs` **aktif dipakai konfigurasi**.
- `CACHE_STORE=database` → tabel `cache`, `cache_locks` **aktif dipakai**.
- `password_reset_tokens` & `migrations` → tabel standar Laravel.
- **Rekomendasi**: **Jangan dihapus**, cukup **disembunyikan dari ERD presentasi & Designer** (`-8` tabel di tampilan ERD).

---

## 3. Temuan Masalah Kualitas Skema

1. **Kolom Referensi Tanpa Foreign Key**:
   - `positions.tier` (`varchar(60)`) merujuk ke `position_tiers.slug` (`varchar(60)`) tanpa FK constraint.
   - `achievements.category` (`varchar(60)`) merujuk ke `achievement_categories.slug` (`varchar(255)`) tanpa FK constraint (dan panjang `varchar` tidak konsisten: `60` vs `255`).
   - `activity_logs.subject_id` adalah kolom polymorphic (memang tidak memakai FK SQL, cukup index komposit `subject_type, subject_id` — sudah ada).
   - `sessions.user_id` tidak memakai FK (standar Laravel agar session tetap aman saat user dihapus).
2. **Tabel Tanpa Index Tambahan (Hanya Primary Key)**:
   - `organization_milestones` (5 baris), `organization_statements` (8 baris) — pertimbangkan index pada `is_published` / `sort_order` / `type` bila perlu.
   - `job_batches`, `migrations`, `password_reset_tokens` (standar Laravel).
3. **Inkonsistensi Tipe Data & Panjang Kolom**:
   - `slug`: mayoritas `varchar(255)`, tetapi `position_tiers.slug` memakai `varchar(60)`.
   - `code`: bervariasi antara `varchar(20)` (`departments`, `divisions`, `finance_categories`, `letter_categories`), `varchar(40)` (`programs`, `positions`, `inventory_items`, `finance_transactions`, `event_registrations`), dan `varchar(255)` (`management_periods`, `roles`).
4. **Penamaan Campur (Indonesia vs Inggris) & Konvensi `*_id`**:
   - Nilai `enum` campur bahasa: `members.status` memakai `'aktif','cuti','non_aktif','alumni'` (Indonesia), `articles.type` memakai `'berita','artikel','pengumuman'`, `aspirations.category` memakai `'aspirasi','kritik','saran','pengaduan'`, sedangkan 15 tabel lainnya memakai nilai `status` berbahasa Inggris (`draft`, `published`, `active`, `archived`, `new`, `pending`, dll.).
   - Penamaan kolom FK tanpa akhiran `_id`: `meeting_minutes.note_taker` (merujuk `members.id`), `tasks.assigned_to` (merujuk `members.id`), `outgoing_letters.signed_by` (merujuk `members.id`).
5. **Pivot `permission_role` & Seeder**:
   - `permission_role` memiliki kolom `id` auto-increment yang nilainya melonjak ke `361..538` untuk 178 baris karena `RolePermissionSeeder::syncPermissions()` melakukan `DB::table('permission_role')->delete()` lalu `insert()`.
   - Secara struktur DB, `permission_role` dan `role_user` sudah memiliki `UNIQUE` index komposit, namun menggunakan `id` sebagai PK alih-alih composite PK. Akan dibersihkan di **Tahap 2**.

---

## 4. Estimasi Dampak Penyederhanaan ERD

- **Total tabel saat ini di DB**: `65` tabel
- **Jika `upload_media` dihapus + 3 tabel lampiran digabung (`attachments`)**: `62` tabel (`-3` tabel)
- **Jika 8 tabel framework disembunyikan dari ERD presentasi**: hanya **54 tabel domain** yang tampil di ERD (atau **53** jika `incoming_letters` + `outgoing_letters` ikut digabung menjadi `letters`), lalu di `docs/ERD.md` dipecah menjadi **11 diagram per modul** (masing-masing hanya 3–7 tabel) agar sangat mudah dibaca dosen/pembimbing.

---

> [!IMPORTANT] Menunggu Persetujuan Anda (Stop Point Tahap 1)
> Sebelum lanjut ke **Tahap 2 (Perbaikan Roles & Permissions)** dan **Tahap 3 (Merapikan Struktur)**, mohon konfirmasi:
> 1. Apakah Anda setuju menghapus tabel `upload_media`?
> 2. Apakah Anda setuju menggabungkan `meeting_attachments`, `task_attachments`, dan `program_documents` menjadi satu tabel polymorphic `attachments`?
> 3. Untuk `incoming_letters` & `outgoing_letters`: apakah ingin **digabung** menjadi `letters` atau **dipertahankan terpisah**?
> 4. Apakah Anda siap saya lanjutkan ke **Tahap 2 (Audit & Perbaikan Keamanan Roles & Permissions)**?
