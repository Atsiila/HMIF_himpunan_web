---
title: "Audit Keamanan RBAC & Rekomendasi Pemisahan Role (Tahap 2)"
tags:
  - report
  - security
  - rbac
  - auto-brain
type: report
status: completed
created: 2026-12-07
project: "[[HMIF_himpunan]]"
---

# Audit Keamanan Roles & Permissions + Rekomendasi Pemisahan Role (Tahap 2)

> [!ABSTRACT] Ringkasan Tahap 2
> Sistem RBAC (`roles`, `permissions`, `permission_role`, `role_user`) telah diaudit dan diperkuat:
> 1. Pivot `permission_role` dan `role_user` kini memakai **composite primary key** tanpa kolom `id` auto-increment (migration `2026_12_07_100000_normalize_rbac_pivot_tables.php`).
> 2. `RolePermissionSeeder` kini **idempotent** (`sync()` + pembersihan cache permission).
> 3. Celah keamanan di `Gate::before`, mass-assignment `User::$fillable`, eskalasi level di `RolePermissionController` & `UserController`, dan proteksi rute `/admin` telah diperbaiki dan diuji dengan PHPUnit.

---

## 1. Temuan Keamanan RBAC & Perbaikan yang Diterapkan

| No | Area | Temuan Sebelumnya | Perbaikan |
|---:|---|---|---|
| 1 | `Gate::before` & `User::isSuperAdmin()` | `isSuperAdmin()` hanya mengecek `code === 'super-admin'` tanpa memeriksa `is_system === true` dan `is_active === true`. Akun `super-admin` yang dinonaktifkan masih lolos `Gate::before`. | `User::isSuperAdmin()` wajib memeriksa `$this->is_active` dan `is_system === true` pada role `super-admin`. |
| 2 | Mass Assignment `User::$fillable` | `is_active` dan `last_login_at` ada di `$fillable`, berisiko bila ada endpoint yang memakai `$request->all()`. | `is_active` dan `last_login_at` dihapus dari `User::$fillable`; perubahan status memakai `forceFill()->save()` secara eksplisit. |
| 3 | Eskalasi Level Role (`RolePermissionController` & `UserController`) | Pengguna dengan izin `users.manage` (mis. level 6) dapat mengedit role `super-admin` (level 1), membuat role level 1, atau menugaskan `super-admin` ke akunnya sendiri. | Ditambahkan `User::canManageRole()` dan `User::canManageUser()` serta `assertAssignableRoles()`: aktor non-SuperAdmin hanya dapat mengelola/menugaskan role dengan `level > highestRoleLevel()`. |
| 4 | Proteksi Rute `/admin` | Rute `GET /admin` (`admin.dashboard`) belum memakai middleware `permission:dashboard.view`. | Ditambahkan `->middleware('permission:dashboard.view')` pada `admin.dashboard`. Seluruh rute sensitif lainnya di `routes/admin.php` sudah terjaga middleware `permission:*`. |
| 5 | Pivot `permission_role` & `role_user` | Memiliki kolom `id` yang melonjak ke `361..538` karena `RolePermissionSeeder` menjalankan `delete()` + `insert()`. | Kolom `id` dihapus dan diganti **composite primary key** (`permission_id, role_id` dan `role_id, user_id`). Seeder diubah memakai `$role->permissions()->sync($ids)` + flush cache. |
| 6 | Cache Permission | `User::permissionSlugs()` di-cache 300 detik (`user.permissions.{id}`). | Dipastikan di-flush saat update user, toggle aktif, update/sync role, maupun saat `RolePermissionSeeder` dijalankan. |

---

## 2. Evaluasi & Rekomendasi Pemisahan Role (Pertanyaan Dosen #2)

Saat ini di HMIF terdapat dua konsep yang sekilas mirip:
1. **`roles` (10 baris)**: `super-admin`, `ketua-umum`, `wakil-ketua`, `sekretaris`, `bendahara`, `kepala-departemen`, `kepala-divisi`, `pengurus`, `anggota`, `alumni`.
2. **`positions` & `position_tiers` (10 jabatan, 9 tier)**: jabatan struktural organisasi per periode (`management_period_id`), lengkap dengan `department_id`, `division_id`, `parent_id` (bagan hierarki), dan riwayat penugasan di `position_assignments`.

### Perbandingan 3 Opsi

| Opsi | Deskripsi | Kelebihan | Kekurangan |
|---|---|---|---|
| **Opsi A** | Tetap satu tabel `roles` dengan kolom `level` + `scope` (`global` / `department` / `division`) | Paling sederhana, perubahan kode minimal. | Masih mencampur nama jabatan (`ketua-umum`, `kepala-departemen`) ke tabel `roles`, sehingga tumpang tindih konsep dengan `positions`. |
| **Opsi B** | Pisahkan role struktural (`Ketua`, `Sekretaris`, `Kadep`, dll.) dari role akses sistem (`admin`, `editor`, `viewer`) di dua grup/tabel role | Membedakan label struktural dan akses sistem. | **Duplikasi konsep** dengan `positions` + `position_tiers` yang sudah menyimpan jabatan struktural per periode! |
| **Opsi C (Direkomendasikan)** | **Pisahkan tegas**: `positions` + `position_tiers` + `position_assignments` = **Jabatan Organisasi** (siapa menjabat apa di periode tertentu, tampil di bagan publik), sedangkan `roles` + `permissions` = **Hak Akses Aplikasi** (mis. `super-admin`, `operator-inti`, `bendahara-akses`, `sekretaris-akses`, `koordinator-konten`, `anggota`, `alumni` + kolom opsional `scope`). | **Zero duplikasi konsep**, selaras dengan tabel `positions` yang sudah ada, kepengurusan bisa berganti periode tanpa merusak hak akses, dan 1 anggota bisa punya jabatan periode tertentu sekaligus hak akses aplikasi yang jelas. | Membutuhkan migrasi pemetaan bertahap untuk user yang saat ini memakai role bernama jabatan. |

> [!RECOMMENDATION] Rekomendasi Utama: **Opsi C**
> Karena aplikasi HMIF **sudah memiliki** tabel `positions`, `position_tiers`, dan `position_assignments` untuk merepresentasikan jabatan organisasi per periode, **Opsi C** adalah arsitektur paling bersih:
> - **`positions` / `position_assignments`**: menjawab *"Apa jabatan dia di HMIF periode 2026/2027?"* (berlaku per periode, bisa demisioner/arsip).
> - **`roles` / `permissions`**: menjawab *"Fitur apa saja yang boleh dia akses di aplikasi?"* (otorisasi sistem, tidak terikat periode).

### Rencana Migrasi Data Aman Menuju Opsi C (Belum Dieksekusi — Menunggu Persetujuan)
Jika Anda menyetujui implementasi Opsi C:
1. Tambah kolom `scope` (`enum('global','department','division')`, default `'global'`) pada `roles` tanpa menghapus role lama.
2. Buat role akses fungsional baru (mis. `system-admin`, `executive-admin`, `finance-admin`, `secretary-admin`, `department-lead`, `staff`, `member`, `alumni`) atau petakan secara eksplisit dari 10 role lama.
3. Jalankan migration data transaksional untuk menyalin assignment `role_user` ke role akses baru (dengan validasi jumlah user tetap sama).
4. Verifikasi seluruh test & UI role, baru nonaktifkan/hapus role lama yang duplikat dengan jabatan.
