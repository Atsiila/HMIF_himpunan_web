---
title: "HMIF_himpunan"
tags:
  - project
  - auto-brain
  - status/active
status: active
created: 2026-11-27
last_updated: 2026-12-02 00:40:00
tech_stack:
  - "[[Laravel 12]]"
  - "[[PHP 8.2+]]"
  - "[[MySQL]]"
  - "[[Tailwind CSS]]"
  - "[[Bootstrap 5]]"
  - "[[Vite]]"
  - "[[Three.js]]"
  - "[[Blender 5.3]]"
skills: []
---

# [[HMIF_himpunan]] Brain & Documentation

> [!INFO] Project Summary
> Aplikasi [[Laravel 12]] untuk **Himpunan Mahasiswa Teknik Informatika (HMIF)** yang menggabungkan Website Publik (`/`) dan HMIF Management System (`/admin`, `/member`) dalam satu database dan sistem akun terpadu.

## 🧭 System Overview & Architecture
- **Type**: Full-stack Web Application ([[Laravel 12]] + [[Vite]])
- **Core Components**:
  - `[[Website Publik]]` (`/`): Profil, struktur organisasi, departemen & divisi, program kerja, kegiatan, berita, galeri, prestasi, dan kontak.
  - `[[HMIF Management System]]` (`/admin`, `/member`): Kepengurusan, anggota, tugas, surat, keuangan, kegiatan, rapat, inventaris, aspirasi, pengumuman, dan laporan.
- **Key Relationships & Flow**: Kedua sistem berbagi satu basis data [[MySQL]] (`hmif`) dan sistem autentikasi/otorisasi berbasis role & permission.

## 🛠️ Tech Stack & Dependencies
- **Core**: [[PHP 8.2+]], [[Laravel 12]], [[MySQL]]
- **Libraries & Tools**: [[bacon/bacon-qr-code]], [[barryvdh/laravel-dompdf]], [[maatwebsite/excel]], [[Bootstrap 5]], [[Tailwind CSS]], [[Vite]], [[Chart.js]], [[GSAP]], [[Lenis]], [[SweetAlert2]]

## 🧠 Custom Agent Skills & Tools
- Belum ada custom skill khusus project.

## 🔬 Research, Reports & Knowledge Base
- **[2026-12-02] [[Laporan Audit Keamanan HMIF_himpunan (Tahap 1)]]**: Audit keamanan menyeluruh (skor risiko: Tinggi; 2 Critical, 5 High, 6 Medium, 4 Low) di [2026-12-02-security-audit.md](file:///c:/laragon/www/HMIF_himpunan/docs/reports/2026-12-02-security-audit.md).
- **[2026-11-05] [[Conventions]]**: Panduan konvensi project di `docs/conventions.md`.
- **[2026-11-05] [[Database Schema]]**: Dokumentasi skema database di `docs/database-schema.md`.

## 📁 Directory Structure
```text
HMIF_himpunan/
├── app/
├── bootstrap/
├── config/
├── database/
├── docs/
├── public/
├── resources/
├── routes/
├── storage/
└── tests/
```

## ✅ Completed Features & Work Log
- **[2026-11-29] [[Audit & Perbaikan UI Publik Desktop/Mobile via Browser]]**: Memverifikasi live site di `http://hmif_himpunan.test/` (0 console error, 0 failed network request) serta memperbaiki 6 temuan UI pada [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss), [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js), [navbar.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/partials/public/navbar.blade.php), dan [home.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/home.blade.php): (1) mematikan `OrbitControls.autoRotate` dan menggantinya dengan ayunan depan halus agar maskot 3D selalu menghadap pengunjung saat melambai & ngoding, (2) memperbaiki kontras gradient headline hero & tombol `.btn-hero-primary`, (3) menambahkan `navbar-dark` + kontras tombol hamburger 44×44px pada mobile, (4) menambahkan pill kaca gelap pada indikator `.hero-scroll-pill` (`Gulir`), (5) menghapus `clipPath` pada `.gs_text_reveal` & mempercepat ScrollTrigger agar descender huruf (`j`, `y`, `g`) tidak terpotong dan elemen tidak tertahan pudar, serta (6) menghilangkan horizontal overflow mobile (`g-4 g-lg-5` & `overflow-x: clip`).
- **[2026-11-29] [[Animasi Ngoding Hologram Transparan (Coding_Type)]]**: Menambahkan perangkat hologram transparan (`Holo_Keyboard_Deck`, `Holo_KeyRow`, `Holo_Code_Panel`, `Holo_CodeLine`) pada tulang `HoloScreen` dan animasi skeletal `Coding_Type` di [build_hmif_mascot.py](file:///c:/laragon/www/HMIF_himpunan/resources/3d/build_hmif_mascot.py), serta menghubungkan transisi otomatis di [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js) agar setelah melambai (`Wave_Greet`), maskot langsung memunculkan hologram transparan dan mengetik/ngoding (`Coding_Type`).
- **[2026-11-29] [[Partikel 3D & Kristal Cyber di Hero 3D Stage]]**: Menambahkan 140 partikel *glowing* cyan/biru elektrik (`THREE.Points` dengan *radial glow sprite* & *additive blending*) serta 12 kristal mikro *octahedron* mengambang yang berorbit di sekitar maskot pada [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js), dengan efek percepatan pusaran dan kilau saat animasi sapaan (`Wave_Greet`) aktif.
- **[2026-11-29] [[Model 3D & Skeleton Maskot HMIF di Blender 5.3]]**: Menghubungkan [[Blender 5.3]] secara *headless* untuk membuat model 3D maskot HMIF bergaya padat & *floating* sesuai referensi dengan *lofting* solid pada torso dan lengan (*gauntlet* menyatu) ([public/models/cyber-mascot.glb](file:///c:/laragon/www/HMIF_himpunan/public/models/cyber-mascot.glb)) dengan file sumber di [resources/3d/hmif_mascot.blend](file:///c:/laragon/www/HMIF_himpunan/resources/3d/hmif_mascot.blend) dan skrip [resources/3d/build_hmif_mascot.py](file:///c:/laragon/www/HMIF_himpunan/resources/3d/build_hmif_mascot.py), lengkap dengan *armature* (`HMIF_Mascot_Armature`: `Root`, `Body`, `Chest`, `Neck`, `Head`, `Halo`, `UpperArm_L/R`, `Forearm_L/R`), mata lengkung cyan glowing, halo melayang, serta 2 animasi skeletal (`Wave_Greet` otomatis saat pengunjung masuk web lalu transisi ke `Idle_Float`, dan bisa diklik untuk melambai lagi) melalui `THREE.AnimationMixer` di [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js).
- **[2026-12-01] [[Dukungan Multi-Pemegang Anggota Divisi di Struktur Publik]]**: Memperbarui [OrganizationController.php](file:///c:/laragon/www/HMIF_himpunan/app/Http/Controllers/Public/OrganizationController.php) (`nodes()` / `holders()`) dan [departments/show.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/departments/show.blade.php) agar seluruh anggota pada jabatan multi-pemegang (seperti `Anggota Divisi MSDMO`, `Humas`, `Medkre`, `Minbak` yang sudah dibuatkan slotnya di `PER-2026A`) tampil lengkap di halaman Struktur Organisasi dan Detail Divisi.
- **[2026-12-01] [[CRUD Tingkat Jabatan Dinamis (PositionTier)]]**: Menambahkan tabel `position_tiers` dan mengubah `positions.tier` dari `ENUM` ke `VARCHAR(60)` ([2026_12_01_210000_create_position_tiers_table.php](file:///c:/laragon/www/HMIF_himpunan/database/migrations/2026_12_01_210000_create_position_tiers_table.php)), model [[PositionTier]] ([PositionTier.php](file:///c:/laragon/www/HMIF_himpunan/app/Models/PositionTier.php)), controller [PositionTierController.php](file:///c:/laragon/www/HMIF_himpunan/app/Http/Controllers/Admin/PositionTierController.php), route `admin.management.tiers.*` di [admin.php](file:///c:/laragon/www/HMIF_himpunan/routes/admin.php), serta modal **Kelola Tingkat Jabatan** ([_tiers-modal.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/admin/management/_tiers-modal.blade.php)) pada Papan Kepengurusan dan form Tambah/Ubah Jabatan agar tingkat jabatan bisa ditambah, diubah, dan dihapus langsung.
- **[2026-12-01] [[Layout Sejajar Bagan Struktur Organisasi & Label Divisi Admin]]**: Mengubah tampilan cabang divisi pada [structure.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/structure.blade.php) & [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss) menjadi `.org-branches` grid mendatar sejajar di desktop (dengan garis penghubung ke pimpinan dan anggota di bawah tiap kepala divisi), serta menyesuaikan seluruh label panel admin dari *Departemen* menjadi **Divisi** di [sidebar.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/partials/admin/sidebar.blade.php), `resources/views/admin/departments/*`, [admin/management/index.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/admin/management/index.blade.php), dan [ManagementController.php](file:///c:/laragon/www/HMIF_himpunan/app/Http/Controllers/Admin/ManagementController.php).
- **[2026-12-01] [[Penyesuaian Struktur Divisi & Data Awal Kepengurusan 2026/2027]]**: Mengisi 4 Divisi (`MSDMO`, `Humas`, `Medkre`, `Minbak`), 6 jabatan inti/kepala divisi, dan 5 penugasan pengurus awal periode `PER-2026A` (mulai `2026-10-30`) serta menyesuaikan seluruh label publik dari *Departemen* menjadi **Divisi** (dan menyembunyikan teks `0 divisi` bila tidak ada sub-divisi) pada [departments/index.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/departments/index.blade.php), [departments/show.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/departments/show.blade.php), [department-card.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/components/public/department-card.blade.php), [home.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/home.blade.php), [navbar.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/partials/public/navbar.blade.php), [footer.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/partials/public/footer.blade.php), dan [public.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/layouts/public.blade.php).
- **[2026-12-01] [[Fix Hapus Penugasan & Hapus Jabatan Papan Kepengurusan]]**: Memperbaiki bug di [ManagementController.php](file:///c:/laragon/www/HMIF_himpunan/app/Http/Controllers/Admin/ManagementController.php) di mana `unassign()` sebelumnya hanya mengisi `ended_at = hari ini` sementara `isActive()` dan `destroyPosition()` menganggap `ended_at >= hari ini` masih aktif sehingga orang tidak terhapus dan jabatan tidak bisa dihapus. Sekarang `unassign()` menghapus baris penugasan pada periode aktif/draft (dan memakai `now()->subDay()` untuk penggantian/arsip), serta `destroyPosition()` mengizinkan penghapusan jabatan pada periode aktif ketika sudah tidak ada pemegang aktif.
- **[2026-11-29] [[Fitur CRUD Kerja Sama Admin & Marquee Publik]]**: Menambahkan menu **Kerja Sama** di sidebar admin ([sidebar.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/partials/admin/sidebar.blade.php)), migrasi tabel `partnerships` ([2026_11_29_180000_create_partnerships_table.php](file:///c:/laragon/www/HMIF_himpunan/database/migrations/2026_11_29_180000_create_partnerships_table.php)), model [[Partnership]] ([Partnership.php](file:///c:/laragon/www/HMIF_himpunan/app/Models/Partnership.php)), controller CRUD ([PartnershipController.php](file:///c:/laragon/www/HMIF_himpunan/app/Http/Controllers/Admin/PartnershipController.php)), view CRUD admin (`resources/views/admin/partnerships/`), serta tampilan marquee bergerak glassmorphic di beranda publik ([home.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/home.blade.php), [HomeController.php](file:///c:/laragon/www/HMIF_himpunan/app/Http/Controllers/Public/HomeController.php), [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss)) yang otomatis tersembunyi tanpa teks apa pun saat data kosong.
- **[2026-11-29] [[Perbaikan Glassmorphism Canvas & 3D Card Hover Menyeluruh]]**: Mengganti latar seksi solid `#f7f9fd` di [home.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/home.blade.php) & [profile.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/profile.blade.php) dengan `.section-glass-band` di atas fixed ambient aurora mesh (`#eaf1ff` + orbs biru/cyan/indigo) agar efek kaca buram `.hmif-card` benar-benar terlihat membiaskan warna; memperbaiki konflik CSS `transition: transform` vs GSAP `quickTo`, memindahkan glowing border `::after` ke `inset: 0; z-index: 3;` agar tidak terpotong `overflow-hidden`, dan mengaktifkan 3D tilt + cursor spotlight otomatis di semua `.hmif-card` publik ([public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss), [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js)).
- **[2026-11-29] [[Optimasi UI Publik Mobile & Tablet Responsif]]**: Menampilkan maskot 3D di mobile dengan `touch-action: pan-y` (agar scroll halaman tidak terhalang canvas WebGL dan bisa di-tap untuk sapaan `Wave_Greet`), menambahkan tombol Search cepat di topbar mobile ([navbar.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/partials/public/navbar.blade.php)) dengan glass drawer menu, merapikan grid tombol Hero, `.org-chart`, `.stat-card`, `.hmif-lightbox`, `.gallery-overlay`, dan kartu album galeri ([gallery/index.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/gallery/index.blade.php), [structure.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/structure.blade.php), [home.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/home.blade.php), [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss), [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js)).
- **[2026-11-29] [[Upgrade Latar Belakang Hero & Page-Hero Cyber Aurora]]**: Mengganti latar belakang hero dan sub-halaman di [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss), [page-hero.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/components/public/page-hero.blade.php), dan [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js) dengan Midnight Cyber Aurora, dot-matrix + grid koordinat, garis batas bercahaya cyan bersih (menghapus lengkungan abu-abu buram di bawah hero), breadcrumb glassmorphic (`.hero-breadcrumb-glass`), serta constellation canvas interaktif di semua sub-halaman.
- **[2026-11-29] [[Optimasi Transisi Route Navbar & Code-Splitting Three.js]]**: Menghapus animasi blokir veil 600ms dan loader 650ms saat pindah route di [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js) & [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss), menambahkan `pointerenter` route prefetching, menghentikan loop animasi WebGL/Canvas saat navigasi, serta memisahkan bundle [[Three.js]] via dynamic `import()` agar hanya dimuat di halaman dengan `#hero-3d-viewer`.
- **[2026-11-29] [[Integrasi Maskot 3D GLB & Three.js Hero Stage]]**: Memasang model 3D `cyber-mascot.glb` ([public/models/cyber-mascot.glb](file:///c:/laragon/www/HMIF_himpunan/public/models/cyber-mascot.glb)) ke Hero 3D Stage menggunakan [[Three.js]] (`GLTFLoader`, `OrbitControls`, `RoomEnvironment`, pencahayaan rim `#2f81fd`/`#38bdf8`, skeleton shimmer saat loading, dan drag-to-rotate interaktif, tanpa torus ring yang memotong model serta posisi `.hero-chip` di `z-index: 4` agar tidak tertimpa) pada [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js), [home.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/home.blade.php), dan [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss).
- **[2026-11-29] [[Upgrade UI Publik Glassmorphism & Interaktif 3D]]**: Memperbarui tampilan publik dengan tema glassmorphism (`backdrop-filter`, specular border, ambient gradient background), animasi 3D interaktif (hero constellation canvas, orbital rings, 3D core cube, 3D card tilt + glare), microinteraction (magnetic buttons, ripple, arrow slide, progress bar animasi, back-to-top circular progress ring), skeleton shimmer progressive image loading, serta Glass Command Palette (`Ctrl+K`) di [public.scss](file:///c:/laragon/www/HMIF_himpunan/resources/sass/public.scss), [public.js](file:///c:/laragon/www/HMIF_himpunan/resources/js/public.js), [public.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/layouts/public.blade.php), [navbar.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/partials/public/navbar.blade.php), dan [home.blade.php](file:///c:/laragon/www/HMIF_himpunan/resources/views/public/home.blade.php).
- **[2026-11-27] [[Import Data Real Anggota & Demisioner 2025/2026]]**: Mengimpor 158 data anggota real (Angkatan 2023, 2024, 2025) dan 47 posisi kepengurusan periode 2025/2026 (`PER-2025A`, status `archived`/demisioner, `ended_at` `2026-10-31`) tanpa mengubah periode aktif `Kepengurusan 2026/2027`.
- **[2026-11-27] [[Relokasi Project ke Laragon]]**: Memindahkan project dari `c:\Users\Lenovo\Documents\Qoder\2026-11-05\0570e9c5` ke `C:\laragon\www\HMIF_himpunan` tanpa mengubah fungsi aplikasi, serta memperbarui symlink `public/storage`.

## 📌 TODO Roadmap & Next Steps
- [x] Inisialisasi dokumentasi `OBSIDIAN_DOC.md`
- [x] Pindah project ke `C:\laragon\www\HMIF_himpunan`
- [x] Verifikasi akses melalui Laragon (`http://HMIF_himpunan.test` atau `http://localhost/HMIF_himpunan/public`) — terverifikasi live di `http://hmif_himpunan.test/` (2026-11-29)
