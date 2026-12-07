---
title: "Dokumentasi ERD Database HMIF (Per Modul)"
tags:
  - erd
  - architecture
  - database
  - auto-brain
type: architecture
status: completed
created: 2026-12-07
project: "[[HMIF_himpunan]]"
---

# Dokumentasi Entity Relationship Diagram (ERD) — `hmif`

> [!ABSTRACT] Ringkasan Skema Database
> Setelah pembersihan database:
> - **Total tabel fisik di MySQL `hmif`**: **62 tabel** (turun dari 65 tabel).
> - **Tabel domain aplikasi**: **54 tabel** (dikelompokkan ke dalam **11 modul** di bawah).
> - **Tabel internal framework Laravel**: **8 tabel** (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `migrations`) — tetap ada untuk runtime aplikasi, tetapi disembunyikan dari ERD presentasi.

---

## Gambaran Besar Antar Modul

```mermaid
flowchart LR
    AUTH["1. Autentikasi & Akses\n(users, roles, permissions)"]
    MEMBER["2. Keanggotaan\n(members, member_dues, achievements)"]
    ORG["3. Kepengurusan\n(periods, departments, divisions, positions)"]
    PROG["4. Program Kerja & Tugas\n(programs, tasks, attachments)"]
    MEET["5. Rapat & Notulen\n(meetings, minutes, participants)"]
    LETTER["6. Surat & Arsip\n(incoming/outgoing_letters, dispositions, documents)"]
    FIN["7. Keuangan\n(transactions, budgets, realizations)"]
    EVENT["8. Kegiatan\n(events, registrations, attendances)"]
    CONTENT["9. Konten & Pengumuman\n(articles, gallery, announcements)"]
    INV["10. Inventaris\n(inventory_items, inventory_loans)"]
    OTHER["11. Sistem & Lainnya\n(aspirations, logs, notifications, settings)"]

    AUTH --> MEMBER
    AUTH --> ORG
    MEMBER --> ORG
    ORG --> PROG
    PROG --> EVENT
    PROG --> FIN
    PROG --> MEET
    PROG --> LETTER
    MEMBER --> EVENT
    MEMBER --> MEET
    MEMBER --> INV
    MEMBER --> OTHER
    AUTH --> CONTENT
```

---

## Modul 1 — Autentikasi & Akses (RBAC)

```mermaid
erDiagram
    users ||--o{ role_user : "memiliki"
    roles ||--o{ role_user : "diberikan ke"
    roles ||--o{ permission_role : "memiliki"
    permissions ||--o{ permission_role : "terhubung ke"

    users {
        bigint id PK
        string name
        string email UK
        string password
        boolean is_active
        timestamp last_login_at
    }
    roles {
        bigint id PK
        string name
        string code UK
        tinyint level
        boolean is_system
    }
    permissions {
        bigint id PK
        string name
        string slug UK
        string module
    }
    role_user {
        bigint role_id PK,FK
        bigint user_id PK,FK
    }
    permission_role {
        bigint permission_id PK,FK
        bigint role_id PK,FK
    }
```

---

## Modul 2 — Keanggotaan & Prestasi

```mermaid
erDiagram
    users |o--o| members : "tautan akun"
    members ||--o{ member_dues : "iuran"
    management_periods ||--o{ member_dues : "periode"
    members ||--o{ achievements : "meraih"
    departments |o--o{ achievements : "terkait"
    achievement_categories ||--o{ achievements : "kategori (slug)"

    members {
        bigint id PK
        string nim UK
        string full_name
        string batch
        enum status "aktif, cuti, non_aktif, alumni"
        bigint user_id FK
    }
    member_dues {
        bigint id PK
        bigint member_id FK
        bigint management_period_id FK
        decimal amount
        enum status "unpaid, partial, paid"
    }
    achievements {
        bigint id PK
        string title
        enum level "lokal, nasional, internasional"
        string category
        date achieved_at
        bigint member_id FK
    }
    achievement_categories {
        bigint id PK
        string name
        string slug UK
        string color
    }
```

---

## Modul 3 — Kepengurusan & Struktur Organisasi

```mermaid
erDiagram
    management_periods ||--o{ departments : "memiliki"
    management_periods ||--o{ divisions : "memiliki"
    management_periods ||--o{ positions : "memiliki"
    management_periods ||--o{ position_assignments : "periode"
    departments ||--o{ divisions : "membawahi"
    departments ||--o{ positions : "departemen"
    divisions |o--o{ positions : "divisi"
    position_tiers ||--o{ positions : "tier (slug)"
    positions |o--o{ positions : "parent_id"
    positions ||--o{ position_assignments : "diisi oleh"
    members ||--o{ position_assignments : "menjabat"

    management_periods {
        bigint id PK
        string code UK
        string name
        enum status "draft, active, archived"
    }
    departments {
        bigint id PK
        bigint management_period_id FK
        string code
        string name
        string slug UK
        bigint head_member_id FK
    }
    divisions {
        bigint id PK
        bigint department_id FK
        string code
        string name
    }
    position_tiers {
        bigint id PK
        string slug UK
        string name
        boolean is_core
        boolean is_single_holder
    }
    positions {
        bigint id PK
        bigint management_period_id FK
        string name
        string tier FK
        bigint parent_id FK
    }
    position_assignments {
        bigint id PK
        bigint position_id FK
        bigint member_id FK
        date started_at
        date ended_at
    }
```

---

## Modul 4 — Program Kerja, Tugas & Lampiran Polymorphic

```mermaid
erDiagram
    management_periods ||--o{ programs : "periode"
    departments |o--o{ programs : "penanggung jawab"
    members |o--o{ programs : "PIC"
    programs ||--o{ program_reports : "LPJ"
    programs |o--o{ tasks : "memiliki tugas"
    events |o--o{ tasks : "terkait kegiatan"
    tasks ||--o{ task_comments : "komentar"
    tasks ||--o{ task_logs : "riwayat pindah"
    programs ||--o{ attachments : "morphMany"
    tasks ||--o{ attachments : "morphMany"

    programs {
        bigint id PK
        string code
        string name
        string slug UK
        enum status "planned, running, finished, postponed, canceled"
        decimal budget
        decimal realization
    }
    tasks {
        bigint id PK
        bigint program_id FK
        string title
        enum column "todo, in_progress, review, done"
        enum priority "low, medium, high, urgent"
        bigint assigned_to FK
    }
    attachments {
        bigint id PK
        string attachable_type
        bigint attachable_id
        string name
        string file_path
        string mime_type
        int size
        bigint uploaded_by FK
    }
    program_reports {
        bigint id PK
        bigint program_id FK
        string title
        longtext content
    }
```

---

## Modul 5 — Rapat & Notulen

```mermaid
erDiagram
    meetings ||--o{ meeting_participants : "peserta"
    members ||--o{ meeting_participants : "hadir"
    meetings ||--o| meeting_minutes : "notulen"
    members |o--o{ meeting_minutes : "notulis"
    meetings ||--o{ attachments : "morphMany"
    programs |o--o{ meetings : "terkait"

    meetings {
        bigint id PK
        string title
        datetime start_at
        string location
        enum status "planned, ongoing, done, canceled"
    }
    meeting_participants {
        bigint id PK
        bigint meeting_id FK
        bigint member_id FK
        enum status "invited, confirmed, attended, absent"
    }
    meeting_minutes {
        bigint id PK
        bigint meeting_id FK
        longtext content
        bigint note_taker FK
    }
```

---

## Modul 6 — Surat & Arsip Dokumen

```mermaid
erDiagram
    letter_categories |o--o{ incoming_letters : "kategori"
    letter_categories |o--o{ outgoing_letters : "kategori"
    incoming_letters ||--o{ dispositions : "didisposisikan"
    departments |o--o{ dispositions : "tujuan"
    members |o--o{ dispositions : "penerima"
    programs |o--o{ outgoing_letters : "terkait"
    members |o--o{ outgoing_letters : "penandatangan"

    incoming_letters {
        bigint id PK
        string letter_number
        string sender
        date letter_date
        enum status "new, disposed, archived"
    }
    outgoing_letters {
        bigint id PK
        string letter_number
        string recipient
        date letter_date
        enum status "draft, pending, approved, sent, archived"
    }
    dispositions {
        bigint id PK
        bigint incoming_letter_id FK
        bigint from_user_id FK
        bigint to_member_id FK
        enum status "pending, processed, done"
    }
    letter_categories {
        bigint id PK
        string code
        string name
    }
    letter_sequences {
        bigint id PK
        int year
        int last_number
    }
    documents {
        bigint id PK
        string name
        string category
        string file_path
        boolean is_public
    }
```

---

## Modul 7 — Keuangan

```mermaid
erDiagram
    finance_categories ||--o{ finance_transactions : "kategori"
    management_periods ||--o{ finance_transactions : "periode"
    programs |o--o{ finance_transactions : "program"
    management_periods ||--o{ budgets : "periode"
    programs |o--o{ budgets : "RAB program"
    budgets ||--o{ budget_realizations : "realisasi"
    finance_transactions |o--o{ budget_realizations : "bukti transaksi"

    finance_categories {
        bigint id PK
        string code
        string name
        enum type "income, expense"
    }
    finance_transactions {
        bigint id PK
        string code UK
        enum type "income, expense"
        decimal amount
        date transaction_date
        enum status "draft, pending, approved, rejected"
    }
    budgets {
        bigint id PK
        string title
        decimal allocated_amount
    }
    budget_realizations {
        bigint id PK
        bigint budget_id FK
        bigint transaction_id FK
        decimal amount
        date realized_at
    }
```

---

## Modul 8 — Kegiatan & Absensi

```mermaid
erDiagram
    programs |o--o{ events : "bagian dari"
    events ||--o{ event_registrations : "pendaftaran"
    members |o--o{ event_registrations : "mendaftar"
    events ||--o{ event_attendances : "absensi"
    event_registrations |o--o| event_attendances : "check-in"

    events {
        bigint id PK
        string title
        string slug UK
        datetime start_at
        enum status "upcoming, ongoing, finished, canceled"
        boolean registration_open
    }
    event_registrations {
        bigint id PK
        bigint event_id FK
        bigint member_id FK
        string code UK
        enum status "pending, confirmed, rejected, attended, canceled"
    }
    event_attendances {
        bigint id PK
        bigint event_id FK
        bigint event_registration_id FK
        datetime checked_in_at
    }
```

---

## Modul 9 — Konten Publik, Galeri & Pengumuman

```mermaid
erDiagram
    article_categories |o--o{ articles : "kategori"
    users |o--o{ articles : "penulis"
    events |o--o{ gallery_albums : "dokumentasi"
    gallery_albums ||--o{ gallery_photos : "berisi"
    announcements ||--o{ announcement_reads : "dibaca oleh"
    users ||--o{ announcement_reads : "membaca"

    articles {
        bigint id PK
        string title
        string slug UK
        enum type "berita, artikel, pengumuman"
        enum status "draft, published"
    }
    gallery_albums {
        bigint id PK
        string title
        string slug UK
        string category
    }
    gallery_photos {
        bigint id PK
        bigint gallery_album_id FK
        string image_path
        smallint sort_order
    }
    announcements {
        bigint id PK
        string title
        enum priority "normal, important, urgent"
        enum audience
        datetime published_at
    }
    organization_statements {
        bigint id PK
        enum type "visi, misi, tujuan, nilai"
        text content
    }
    organization_milestones {
        bigint id PK
        string year
        string title
    }
    partnerships {
        bigint id PK
        string name
        string logo
        boolean is_published
    }
```

---

## Modul 10 — Inventaris

```mermaid
erDiagram
    departments |o--o{ inventory_items : "milik"
    inventory_items ||--o{ inventory_loans : "dipinjam"
    members |o--o{ inventory_loans : "peminjam"
    users |o--o{ inventory_loans : "petugas"

    inventory_items {
        bigint id PK
        string code UK
        string name
        int quantity
        string condition
    }
    inventory_loans {
        bigint id PK
        bigint inventory_item_id FK
        bigint member_id FK
        date borrowed_at
        date due_at
        enum status "borrowed, returned, overdue, lost"
    }
```

---

## Modul 11 — Aspirasi, Log & Pengaturan

```mermaid
erDiagram
    aspirations ||--o{ aspiration_responses : "ditanggapi"
    users ||--o{ aspiration_responses : "penanggap"
    users |o--o{ activity_logs : "melakukan"
    users ||--o{ notifications : "menerima"

    aspirations {
        bigint id PK
        enum category "aspirasi, kritik, saran, pengaduan"
        string title
        enum status "new, in_progress, responded, closed"
        boolean is_anonymous
    }
    aspiration_responses {
        bigint id PK
        bigint aspiration_id FK
        bigint user_id FK
        text body
    }
    contact_messages {
        bigint id PK
        string name
        string email
        enum status "new, read, replied, archived"
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        string action
        string subject_type
        bigint subject_id
    }
    notifications {
        bigint id PK
        bigint user_id FK
        string title
        timestamp read_at
    }
    settings {
        bigint id PK
        string key UK
        longtext value
        string group
    }
```

---

## Kamus Data Ringkas (Tabel Utama)

| Tabel | Fungsi Utama | Kolom Kunci |
|---|---|---|
| `users` | Akun login aplikasi | `id`, `email` (UK), `is_active`, `last_login_at` |
| `roles` & `permissions` | Hak akses berbasis role & slug `modul.aksi` | `roles.code` (UK), `roles.level`, `permissions.slug` (UK) |
| `members` | Data induk anggota HMIF (158+ anggota) | `nim` (UK), `batch`, `status`, `user_id` (FK) |
| `management_periods` | Periode kepengurusan (1 periode `active` pada satu waktu) | `code` (UK), `status` |
| `positions` & `position_assignments` | Bagan jabatan struktural & riwayat pemegang per periode | `tier` (FK -> `position_tiers.slug`), `parent_id` |
| `programs` & `tasks` | Program kerja & papan tugas Kanban | `programs.slug` (UK), `tasks.column`, `tasks.priority` |
| `attachments` | Lampiran file polymorphic untuk `Program`, `Task`, dan `Meeting` | `attachable_type`, `attachable_id`, `file_path` |
| `finance_transactions` & `budgets` | Kas masuk/keluar & RAB | `code` (UK), `type`, `amount`, `status` |
| `events`, `event_registrations`, `event_attendances` | Kegiatan, pendaftaran & absensi QR | `events.slug` (UK), `event_registrations.code` (UK) |

---

## Panduan Merapikan Tampilan di phpMyAdmin Designer (Saat Presentasi)

1. **Sembunyikan Tabel Framework (8 tabel)**:
   Di phpMyAdmin Designer, klik ikon **Show/Hide Tables** pada bilah kiri, lalu sembunyikan centang pada:
   `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `migrations`.
2. **Buat Halaman Designer Terpisah per Kelompok**:
   Jangan menumpuk 54 tabel dalam 1 kanvas Designer. Gunakan menu **Page → Create Page** di Designer untuk membuat 3–4 halaman tematik:
   - *Halaman 1 — Core & Organisasi*: `users`, `roles`, `permissions`, `permission_role`, `role_user`, `members`, `management_periods`, `departments`, `divisions`, `positions`, `position_tiers`, `position_assignments`.
   - *Halaman 2 — Operasional (Proker, Rapat, Surat, Keuangan)*: `programs`, `tasks`, `attachments`, `meetings`, `meeting_minutes`, `incoming_letters`, `outgoing_letters`, `dispositions`, `finance_transactions`, `budgets`.
   - *Halaman 3 — Kegiatan, Konten & Inventaris*: `events`, `event_registrations`, `event_attendances`, `articles`, `gallery_albums`, `gallery_photos`, `announcements`, `inventory_items`, `inventory_loans`.
3. **Simpan Tata Letak**: Klik **Save Page** di Designer agar posisi kotak tabel tersimpan otomatis di database `phpmyadmin` lokal dan siap dibuka langsung saat presentasi.
