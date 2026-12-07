# Referensi skema MySQL HMIF (dibuat otomatis dari database aktif)

## `achievements`
- `id` bigint unsigned NOT NULL
- `title` varchar(255) NOT NULL
- `description` text
- `organizer` varchar(255)
- `level` enum('lokal','nasional','internasional') NOT NULL default nasional
- `category` varchar(60) NOT NULL default kompetisi
- `achieved_at` date NOT NULL
- `member_id` bigint unsigned
- `department_id` bigint unsigned
- `image` varchar(255)
- `is_published` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `activity_logs`
- `id` bigint unsigned NOT NULL
- `user_id` bigint unsigned
- `action` varchar(60) NOT NULL
- `description` varchar(255) NOT NULL
- `subject_type` varchar(120)
- `subject_id` bigint unsigned
- `properties` json
- `ip_address` varchar(45)
- `user_agent` varchar(255)
- `created_at` timestamp
- `updated_at` timestamp

## `announcement_reads`
- `id` bigint unsigned NOT NULL
- `announcement_id` bigint unsigned NOT NULL
- `user_id` bigint unsigned NOT NULL
- `read_at` timestamp

## `announcements`
- `id` bigint unsigned NOT NULL
- `title` varchar(255) NOT NULL
- `content` longtext NOT NULL
- `priority` enum('normal','important','urgent') NOT NULL default normal
- `audience` enum('all','pengurus','anggota','departemen','divisi','angkatan') NOT NULL default all
- `department_id` bigint unsigned
- `division_id` bigint unsigned
- `batch` varchar(255)
- `attachment` varchar(255)
- `published_at` datetime NOT NULL
- `expires_at` datetime
- `created_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `article_categories`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `slug` varchar(255) NOT NULL
- `color` varchar(20) NOT NULL default #2f81fd
- `created_at` timestamp
- `updated_at` timestamp

## `articles`
- `id` bigint unsigned NOT NULL
- `title` varchar(255) NOT NULL
- `slug` varchar(255) NOT NULL
- `excerpt` varchar(500)
- `content` longtext NOT NULL
- `cover` varchar(255)
- `article_category_id` bigint unsigned
- `author_id` bigint unsigned
- `type` enum('berita','artikel','pengumuman') NOT NULL default berita
- `status` enum('draft','published') NOT NULL default draft
- `published_at` datetime
- `views` int unsigned NOT NULL default 0
- `is_featured` tinyint(1) NOT NULL default 0
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `aspiration_responses`
- `id` bigint unsigned NOT NULL
- `aspiration_id` bigint unsigned NOT NULL
- `user_id` bigint unsigned NOT NULL
- `body` text NOT NULL
- `created_at` timestamp
- `updated_at` timestamp

## `aspirations`
- `id` bigint unsigned NOT NULL
- `name` varchar(255)
- `email` varchar(255)
- `is_anonymous` tinyint(1) NOT NULL default 0
- `category` enum('aspirasi','kritik','saran','pengaduan') NOT NULL default aspirasi
- `title` varchar(255) NOT NULL
- `content` text NOT NULL
- `department_id` bigint unsigned
- `status` enum('new','in_progress','responded','closed') NOT NULL default new
- `member_id` bigint unsigned
- `ip_address` varchar(45)
- `created_at` timestamp
- `updated_at` timestamp

## `budget_realizations`
- `id` bigint unsigned NOT NULL
- `budget_id` bigint unsigned NOT NULL
- `transaction_id` bigint unsigned
- `amount` decimal(14,2) NOT NULL
- `realized_at` date NOT NULL
- `note` text
- `created_at` timestamp
- `updated_at` timestamp

## `budgets`
- `id` bigint unsigned NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `program_id` bigint unsigned
- `department_id` bigint unsigned
- `name` varchar(255) NOT NULL
- `amount` decimal(14,2) NOT NULL
- `allocated_at` date
- `notes` text
- `created_at` timestamp
- `updated_at` timestamp

## `cache`
- `key` varchar(255) NOT NULL
- `value` mediumtext NOT NULL
- `expiration` int NOT NULL

## `cache_locks`
- `key` varchar(255) NOT NULL
- `owner` varchar(255) NOT NULL
- `expiration` int NOT NULL

## `contact_messages`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `email` varchar(255) NOT NULL
- `phone` varchar(30)
- `subject` varchar(255) NOT NULL
- `message` text NOT NULL
- `status` enum('new','read','replied','archived') NOT NULL default new
- `reply_body` text
- `replied_by` bigint unsigned
- `replied_at` timestamp
- `ip_address` varchar(45)
- `created_at` timestamp
- `updated_at` timestamp

## `departments`
- `id` bigint unsigned NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `code` varchar(20) NOT NULL
- `slug` varchar(255) NOT NULL
- `description` text
- `logo` varchar(255)
- `head_member_id` bigint unsigned
- `sort_order` smallint unsigned NOT NULL default 0
- `is_published` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `dispositions`
- `id` bigint unsigned NOT NULL
- `incoming_letter_id` bigint unsigned NOT NULL
- `from_user_id` bigint unsigned
- `to_member_id` bigint unsigned
- `department_id` bigint unsigned
- `note` text
- `status` enum('pending','processed','done') NOT NULL default pending
- `created_at` timestamp
- `updated_at` timestamp

## `divisions`
- `id` bigint unsigned NOT NULL
- `department_id` bigint unsigned NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `code` varchar(20) NOT NULL
- `description` text
- `image` varchar(255)
- `head_member_id` bigint unsigned
- `sort_order` smallint unsigned NOT NULL default 0
- `is_published` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `documents`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `category` varchar(60) NOT NULL default umum
- `file_path` varchar(255) NOT NULL
- `mime_type` varchar(100)
- `size` int unsigned NOT NULL default 0
- `management_period_id` bigint unsigned
- `department_id` bigint unsigned
- `is_public` tinyint(1) NOT NULL default 0
- `uploaded_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `event_attendances`
- `id` bigint unsigned NOT NULL
- `event_id` bigint unsigned NOT NULL
- `event_registration_id` bigint unsigned
- `member_id` bigint unsigned
- `method` enum('qr','manual') NOT NULL default manual
- `checked_in_by` bigint unsigned
- `checked_in_at` datetime NOT NULL
- `created_at` timestamp
- `updated_at` timestamp

## `event_registrations`
- `id` bigint unsigned NOT NULL
- `event_id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `email` varchar(255) NOT NULL
- `phone` varchar(30)
- `nim` varchar(30)
- `code` varchar(40) NOT NULL
- `status` enum('pending','confirmed','rejected','attended','canceled') NOT NULL default pending
- `member_id` bigint unsigned
- `notes` text
- `created_at` timestamp
- `updated_at` timestamp

## `events`
- `id` bigint unsigned NOT NULL
- `program_id` bigint unsigned
- `department_id` bigint unsigned
- `management_period_id` bigint unsigned
- `title` varchar(255) NOT NULL
- `slug` varchar(255) NOT NULL
- `description` text
- `location` varchar(255)
- `start_at` datetime NOT NULL
- `end_at` datetime
- `capacity` int unsigned
- `status` enum('upcoming','ongoing','finished','canceled') NOT NULL default upcoming
- `cover` varchar(255)
- `registration_open` tinyint(1) NOT NULL default 0
- `registration_deadline` datetime
- `qr_secret` varchar(64)
- `is_published` tinyint(1) NOT NULL default 1
- `created_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `failed_jobs`
- `id` bigint unsigned NOT NULL
- `uuid` varchar(255) NOT NULL
- `connection` text NOT NULL
- `queue` text NOT NULL
- `payload` longtext NOT NULL
- `exception` longtext NOT NULL
- `failed_at` timestamp NOT NULL default CURRENT_TIMESTAMP

## `finance_categories`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `type` enum('income','expense') NOT NULL
- `code` varchar(20) NOT NULL
- `is_active` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp

## `finance_transactions`
- `id` bigint unsigned NOT NULL
- `code` varchar(40) NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `type` enum('income','expense') NOT NULL
- `finance_category_id` bigint unsigned NOT NULL
- `program_id` bigint unsigned
- `department_id` bigint unsigned
- `transaction_date` date NOT NULL
- `amount` decimal(14,2) NOT NULL
- `description` varchar(255) NOT NULL
- `evidence_path` varchar(255)
- `status` enum('draft','pending','approved','rejected') NOT NULL default pending
- `submitted_by` bigint unsigned
- `approved_by` bigint unsigned
- `approved_at` timestamp
- `rejected_reason` varchar(255)
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `gallery_albums`
- `id` bigint unsigned NOT NULL
- `title` varchar(255) NOT NULL
- `slug` varchar(255) NOT NULL
- `description` text
- `category` varchar(60) NOT NULL default kegiatan
- `event_id` bigint unsigned
- `cover` varchar(255)
- `is_published` tinyint(1) NOT NULL default 1
- `created_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `gallery_photos`
- `id` bigint unsigned NOT NULL
- `gallery_album_id` bigint unsigned NOT NULL
- `image_path` varchar(255) NOT NULL
- `caption` varchar(255)
- `sort_order` smallint unsigned NOT NULL default 0
- `created_at` timestamp
- `updated_at` timestamp

## `incoming_letters`
- `id` bigint unsigned NOT NULL
- `letter_number` varchar(80) NOT NULL
- `reference_number` varchar(80)
- `letter_category_id` bigint unsigned
- `sender` varchar(255) NOT NULL
- `letter_date` date NOT NULL
- `received_date` date NOT NULL
- `subject` varchar(255) NOT NULL
- `description` text
- `file_path` varchar(255)
- `status` enum('new','disposed','archived') NOT NULL default new
- `created_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `inventory_items`
- `id` bigint unsigned NOT NULL
- `code` varchar(40) NOT NULL
- `name` varchar(255) NOT NULL
- `category` varchar(60) NOT NULL default umum
- `quantity` int unsigned NOT NULL default 0
- `unit` varchar(30) NOT NULL default pcs
- `condition` enum('baik','rusak_ringan','rusak_berat','hilang') NOT NULL default baik
- `location` varchar(255)
- `image` varchar(255)
- `acquired_at` date
- `department_id` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `inventory_loans`
- `id` bigint unsigned NOT NULL
- `inventory_item_id` bigint unsigned NOT NULL
- `member_id` bigint unsigned
- `borrower_name` varchar(255) NOT NULL
- `quantity` int unsigned NOT NULL default 1
- `borrowed_at` date NOT NULL
- `due_at` date
- `returned_at` date
- `status` enum('borrowed','returned','overdue','lost') NOT NULL default borrowed
- `purpose` varchar(255)
- `condition_note` text
- `handled_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp

## `job_batches`
- `id` varchar(255) NOT NULL
- `name` varchar(255) NOT NULL
- `total_jobs` int NOT NULL
- `pending_jobs` int NOT NULL
- `failed_jobs` int NOT NULL
- `failed_job_ids` longtext NOT NULL
- `options` mediumtext
- `cancelled_at` int
- `created_at` int NOT NULL
- `finished_at` int

## `jobs`
- `id` bigint unsigned NOT NULL
- `queue` varchar(255) NOT NULL
- `payload` longtext NOT NULL
- `attempts` tinyint unsigned NOT NULL
- `reserved_at` int unsigned
- `available_at` int unsigned NOT NULL
- `created_at` int unsigned NOT NULL

## `letter_categories`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `code` varchar(20) NOT NULL
- `description` varchar(255)
- `created_at` timestamp
- `updated_at` timestamp

## `letter_sequences`
- `id` bigint unsigned NOT NULL
- `period_key` varchar(20) NOT NULL
- `last_number` int unsigned NOT NULL default 0
- `created_at` timestamp
- `updated_at` timestamp

## `management_periods`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `code` varchar(255) NOT NULL
- `year_start` year NOT NULL
- `year_end` year NOT NULL
- `start_date` date
- `end_date` date
- `status` enum('draft','active','archived') NOT NULL default draft
- `description` text
- `show_in_archive` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `meeting_attachments`
- `id` bigint unsigned NOT NULL
- `meeting_id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `file_path` varchar(255) NOT NULL
- `size` int unsigned NOT NULL default 0
- `created_at` timestamp
- `updated_at` timestamp

## `meeting_minutes`
- `id` bigint unsigned NOT NULL
- `meeting_id` bigint unsigned NOT NULL
- `content` longtext NOT NULL
- `decisions` text
- `note_taker` bigint unsigned
- `approved_at` timestamp
- `created_at` timestamp
- `updated_at` timestamp

## `meeting_participants`
- `id` bigint unsigned NOT NULL
- `meeting_id` bigint unsigned NOT NULL
- `member_id` bigint unsigned NOT NULL
- `status` enum('invited','confirmed','attended','absent') NOT NULL default invited
- `checked_in_at` timestamp
- `created_at` timestamp
- `updated_at` timestamp

## `meetings`
- `id` bigint unsigned NOT NULL
- `title` varchar(255) NOT NULL
- `agenda` text
- `department_id` bigint unsigned
- `program_id` bigint unsigned
- `management_period_id` bigint unsigned
- `scheduled_at` datetime NOT NULL
- `ended_at` datetime
- `location` varchar(255)
- `online_link` varchar(255)
- `status` enum('planned','ongoing','done','canceled') NOT NULL default planned
- `created_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `member_dues`
- `id` bigint unsigned NOT NULL
- `member_id` bigint unsigned NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `due_for` date NOT NULL
- `amount` decimal(14,2) NOT NULL
- `paid_amount` decimal(14,2) NOT NULL default 0.00
- `status` enum('unpaid','partial','paid') NOT NULL default unpaid
- `method` enum('cash','transfer','other')
- `paid_at` date
- `proof_path` varchar(255)
- `verified_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp

## `members`
- `id` bigint unsigned NOT NULL
- `nim` varchar(30) NOT NULL
- `full_name` varchar(255) NOT NULL
- `study_program` varchar(255) NOT NULL default Teknik Informatika
- `batch` year NOT NULL
- `email` varchar(255)
- `phone` varchar(30)
- `address` text
- `photo` varchar(255)
- `status` enum('aktif','cuti','non_aktif','alumni') NOT NULL default aktif
- `gender` enum('L','P')
- `joined_at` date
- `notes` text
- `user_id` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `migrations`
- `id` int unsigned NOT NULL
- `migration` varchar(255) NOT NULL
- `batch` int NOT NULL

## `notifications`
- `id` bigint unsigned NOT NULL
- `user_id` bigint unsigned NOT NULL
- `title` varchar(255) NOT NULL
- `body` text
- `url` varchar(255)
- `icon` varchar(40) NOT NULL default bi-bell
- `type` varchar(40) NOT NULL default info
- `read_at` timestamp
- `created_at` timestamp
- `updated_at` timestamp

## `organization_milestones`
- `id` bigint unsigned NOT NULL
- `year` year NOT NULL
- `title` varchar(255) NOT NULL
- `description` text NOT NULL
- `image` varchar(255)
- `sort_order` smallint unsigned NOT NULL default 0
- `is_published` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp

## `organization_statements`
- `id` bigint unsigned NOT NULL
- `type` enum('visi','misi','tujuan','nilai') NOT NULL
- `title` varchar(255)
- `content` text NOT NULL
- `icon` varchar(40)
- `sort_order` smallint unsigned NOT NULL default 0
- `is_published` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp

## `outgoing_letters`
- `id` bigint unsigned NOT NULL
- `letter_number` varchar(80) NOT NULL
- `letter_category_id` bigint unsigned
- `recipient` varchar(255) NOT NULL
- `letter_date` date NOT NULL
- `subject` varchar(255) NOT NULL
- `body` longtext
- `file_path` varchar(255)
- `program_id` bigint unsigned
- `status` enum('draft','pending','approved','sent','archived') NOT NULL default draft
- `signed_by` bigint unsigned
- `created_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `password_reset_tokens`
- `email` varchar(255) NOT NULL
- `token` varchar(255) NOT NULL
- `created_at` timestamp

## `permission_role`
- `id` bigint unsigned NOT NULL
- `permission_id` bigint unsigned NOT NULL
- `role_id` bigint unsigned NOT NULL

## `permissions`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `slug` varchar(255) NOT NULL
- `module` varchar(255) NOT NULL
- `created_at` timestamp
- `updated_at` timestamp

## `position_assignments`
- `id` bigint unsigned NOT NULL
- `position_id` bigint unsigned NOT NULL
- `member_id` bigint unsigned NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `started_at` date
- `ended_at` date
- `created_at` timestamp
- `updated_at` timestamp

## `positions`
- `id` bigint unsigned NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `code` varchar(40) NOT NULL
- `tier` enum('ketua','wakil_ketua','sekretaris','bendahara','kepala_departemen','kepala_divisi','pengurus','anggota') NOT NULL
- `department_id` bigint unsigned
- `division_id` bigint unsigned
- `parent_id` bigint unsigned
- `sort_order` smallint unsigned NOT NULL default 0
- `is_published` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp

## `program_documents`
- `id` bigint unsigned NOT NULL
- `program_id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `file_path` varchar(255) NOT NULL
- `mime_type` varchar(100)
- `size` int unsigned NOT NULL default 0
- `uploaded_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp

## `program_reports`
- `id` bigint unsigned NOT NULL
- `program_id` bigint unsigned NOT NULL
- `title` varchar(255) NOT NULL
- `content` longtext
- `file_path` varchar(255)
- `created_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp

## `programs`
- `id` bigint unsigned NOT NULL
- `code` varchar(40) NOT NULL
- `name` varchar(255) NOT NULL
- `slug` varchar(255) NOT NULL
- `management_period_id` bigint unsigned NOT NULL
- `department_id` bigint unsigned
- `division_id` bigint unsigned
- `pic_member_id` bigint unsigned
- `description` text
- `targets` text
- `budget` decimal(14,2) NOT NULL default 0.00
- `realization` decimal(14,2) NOT NULL default 0.00
- `status` enum('planned','running','finished','postponed','canceled') NOT NULL default planned
- `progress` tinyint unsigned NOT NULL default 0
- `start_date` date
- `end_date` date
- `image` varchar(255)
- `is_published` tinyint(1) NOT NULL default 1
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `role_user`
- `id` bigint unsigned NOT NULL
- `role_id` bigint unsigned NOT NULL
- `user_id` bigint unsigned NOT NULL

## `roles`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `code` varchar(255) NOT NULL
- `level` tinyint unsigned NOT NULL default 100
- `description` varchar(255)
- `is_system` tinyint(1) NOT NULL default 0
- `created_at` timestamp
- `updated_at` timestamp

## `sessions`
- `id` varchar(255) NOT NULL
- `user_id` bigint unsigned
- `ip_address` varchar(45)
- `user_agent` text
- `payload` longtext NOT NULL
- `last_activity` int NOT NULL

## `settings`
- `id` bigint unsigned NOT NULL
- `key` varchar(255) NOT NULL
- `value` longtext
- `group` varchar(40) NOT NULL default general
- `type` enum('text','textarea','image','color','boolean','select') NOT NULL default text
- `label` varchar(255) NOT NULL
- `options` json
- `is_public` tinyint(1) NOT NULL default 1
- `sort_order` smallint unsigned NOT NULL default 0
- `created_at` timestamp
- `updated_at` timestamp

## `task_attachments`
- `id` bigint unsigned NOT NULL
- `task_id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `file_path` varchar(255) NOT NULL
- `size` int unsigned NOT NULL default 0
- `uploaded_by` bigint unsigned
- `created_at` timestamp
- `updated_at` timestamp

## `task_comments`
- `id` bigint unsigned NOT NULL
- `task_id` bigint unsigned NOT NULL
- `user_id` bigint unsigned NOT NULL
- `body` text NOT NULL
- `created_at` timestamp
- `updated_at` timestamp

## `task_logs`
- `id` bigint unsigned NOT NULL
- `task_id` bigint unsigned NOT NULL
- `user_id` bigint unsigned
- `from_column` varchar(30)
- `to_column` varchar(30)
- `created_at` timestamp
- `updated_at` timestamp

## `tasks`
- `id` bigint unsigned NOT NULL
- `program_id` bigint unsigned
- `event_id` bigint unsigned
- `department_id` bigint unsigned
- `management_period_id` bigint unsigned
- `title` varchar(255) NOT NULL
- `description` text
- `column` enum('todo','in_progress','review','done') NOT NULL default todo
- `priority` enum('low','medium','high','urgent') NOT NULL default medium
- `assigned_to` bigint unsigned
- `created_by` bigint unsigned
- `due_date` date
- `sort_order` smallint unsigned NOT NULL default 0
- `completed_at` datetime
- `created_at` timestamp
- `updated_at` timestamp
- `deleted_at` timestamp

## `upload_media`
- `id` bigint unsigned NOT NULL
- `uuid` varchar(36) NOT NULL
- `collection` varchar(60)
- `file_path` varchar(255) NOT NULL
- `original_name` varchar(255) NOT NULL
- `mime_type` varchar(100)
- `size` int unsigned NOT NULL default 0
- `uploaded_by` bigint unsigned
- `is_used` tinyint(1) NOT NULL default 0
- `created_at` timestamp
- `updated_at` timestamp

## `users`
- `id` bigint unsigned NOT NULL
- `name` varchar(255) NOT NULL
- `email` varchar(255) NOT NULL
- `email_verified_at` timestamp
- `password` varchar(255) NOT NULL
- `avatar` varchar(255)
- `is_active` tinyint(1) NOT NULL default 1
- `last_login_at` timestamp
- `phone` varchar(30)
- `remember_token` varchar(100)
- `created_at` timestamp
- `updated_at` timestamp

