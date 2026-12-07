# HMIF — Website Organisasi & Sistem Manajemen

Aplikasi Laravel 12 untuk **Himpunan Mahasiswa Teknik Informatika (HMIF)**. Satu project berisi dua sistem yang memakai database dan sistem akun yang sama:

1. **Website publik** (`/`) — profil, struktur organisasi, departemen & divisi, program kerja, kegiatan, berita, galeri, prestasi, kontak.
2. **HMIF Management System** (`/admin`, `/member`) — kepengurusan, anggota, tugas, surat, keuangan, kegiatan, rapat, inventaris, aspirasi, pengumuman, dan laporan.

> **Penting.** Seluruh isi database contoh (nama pengurus, program kerja, berita, angka keuangan, foto) adalah **placeholder** yang jelas-jelas data uji dan harus diganti lewat layar manajemen. Logo resmi organisasi **tidak** disertakan — tersedia tempat unggah logo dan favicon di menu *Pengaturan*.

---

## 1. Prasyarat (Laragon)

| Komponen | Versi minimal | Catatan |
| --- | --- | --- |
| Laragon | 6.x | Apache/MySQL + PHP 8.3 sudah aktif |
| PHP | 8.3 | extension yang dipakai: `pdo_mysql`, `gd`/`zip`, `fileinfo`, `intl`, `mbstring`, `xml` |
| Composer | 2.x | |
| Node.js + npm | 20 / 10 | untuk `npm run build` (Vite) |
| MySQL | 8.x | dipakai `enum` & `foreign key` |

Cek cepat:

```bash
php -v && composer -V && node -v && npm -v
```

## 2. Menjalankan di Laragon

### a. Letakkan project

Simpan folder project di `C:\laragon\www\hmif-web`, lalu buat *pretty domain* Laragon: `http://hmif-web.test`.

### b. Buat database

phpMyAdmin → *Create database* `hmif` (collation `utf8mb4_unicode_ci`), atau:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS hmif CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### c. Konfigurasi environment

```bash
cd C:\laragon\www\hmif-web
copy .env.example .env
php artisan key:generate
```

Pastikan baris berikut di `.env` sesuai kondisi lokal:

```env
APP_NAME=HMIF
APP_URL=http://hmif-web.test
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hmif
DB_USERNAME=root
DB_PASSWORD=
HMIF_SUPER_ADMIN_PASSWORD=ganti-dengan-password-anda
```

### d. Install dependensi, migrasi, seed, dan build asset

```bash
composer install
npm install
php artisan migrate --seed
php artisan storage:link
npm run build
```

`php artisan migrate --seed` menjalankan empat seeder berurutan: `RolePermissionSeeder` (10 role + permission), `SettingSeeder` (pengaturan branding/tema/kontak), `SuperAdminSeeder` (satu Super Admin), `DemoDataSeeder` (data contoh seluruh modul).

### e. Jalankan

Di Laragon klik **WWW → hmif-web → Apache**, atau jalankan server PHP sendiri:

```bash
php artisan serve --host=127.0.0.1 --port=8123
```

Buka:

- Website publik: `http://127.0.0.1:8123/`
- Login manajemen: `http://127.0.0.1:8123/login`

Untuk pengembangan frontend (SCSS/JS berubah otomatis):

```bash
npm run dev
```

### f. Menjalankan antrean & jadwal (opsional)

Notifikasi dan ekspor besar memakai queue database:

```bash
php artisan queue:work --tries=3
php artisan schedule:work
```

## 3. Akun demo

Password semuanya `password` (kecuali Super Admin bila `HMIF_SUPER_ADMIN_PASSWORD` diisi).

| Role | Email |
| --- | --- |
| Super Admin | `superadmin@hmif.local` |
| Ketua Umum | `ketua@hmif.local` |
| Wakil Ketua | `wakil@hmif.local` |
| Sekretaris | `sekretaris@hmif.local` |
| Bendahara | `bendahara@hmif.local` |
| Kepala Departemen | `kadep@hmif.local` |
| Kepala Divisi | `kadiv@hmif.local` |
| Pengurus | `pengurus@hmif.local` |
| Anggota | `anggota@hmif.local` |
| Alumni | `alumni@hmif.local` |

Setelah login, akun manajemen diarahkan ke `/admin` dan akun Anggota/Alumni ke `/member`.

## 4. Fitur website publik

| Halaman | Rute | Isi |
| --- | --- | --- |
| Beranda | `/` | 10 bagian: hero, statistik (counter), tentang, program unggulan, kegiatan terbaru, berita, galeri, prestasi, ajakan bergabung, footer |
| Profil | `/profil` | sejarah, visi–misi–tujuan–nilai, milestone, susunan singkat |
| Struktur Organisasi | `/struktur-organisasi` | bagan dibangun dari tabel `positions` + `position_assignments` periode aktif, **tidak ada yang di-hardcode** |
| Arsip Kepengurusan | `/arsip-kepengurusan` | struktur periode lama (`status = archived`) |
| Departemen & Divisi | `/departemen`, `/departemen/{slug}` | |
| Program Kerja | `/program-kerja`, `/program-kerja/{slug}` | filter periode & status, capaian & realisasi |
| Kegiatan | `/kegiatan`, `/kegiatan/{slug}` + `/kegiatan/{slug}/daftar` | daftar kegiatan + formulir pendaftaran |
| Berita & Artikel | `/berita?q=…`, `/berita/{slug}` | kategori, pencarian, artikel terkait, hitung views per sesi |
| Galeri | `/galeri?kategori=…`, `/galeri/{slug}` | album, filter, lightbox |
| Prestasi | `/prestasi` | capaian + level lokal/nasional/internasional |
| Kontak | `/kontak` | info + formulir pesan (honeypot + throttle) |
| Aspirasi | `/aspirasi` | kritik/saran/pengaduan, opsi anonim |

## 5. Fitur HMIF Management System

Modul A–M pada `/admin`:

| Kode | Modul | Kemampuan utama |
| --- | --- | --- |
| A | Dashboard | kartu ringkasan, grafik Chart.js, tugas & pengumuman terbaru, notifikasi |
| B | Anggota | CRUD, pencarian & filter, unggah pas foto, **impor/ekspor Excel**, tautan ke akun login |
| C | Kepengurusan & Periode | buat periode, aktivasi (periode lama otomatis diarsipkan, **data lama tidak dihapus**), arsip, struktur jabatan, penugasan |
| D | Departemen & Divisi | CRUD, kepala, urutan tampil, publikasi ke website |
| E | Program Kerja | CRUD, target, anggaran vs realisasi, dokumen, laporan kemajuan |
| F | Tugas (Kanban) | papan 4 kolom, seret antar kolom, prioritas, penanggung jawab |
| G | Surat | nomor surat otomatis, disposisi, **unduh PDF** |
| H | Keuangan | kategori, transaksi, anggaran, setujui/tolak, bukti; **akses terbatas `finance.view`** |
| I | Kegiatan & Absensi | CRUD kegiatan, pendaftaran publik, **kode QR absensi**, rekap hadir |
| J | Rapat | agenda, notulen, kehadiran |
| K | Inventaris | barang, kondisi, peminjaman & pengembalian |
| L | Aspirasi | daftar & tanggapan; identitas pelapor anonim **tidak pernah** ditampilkan |
| M | Pengumuman & Konten Website | pengumuman ber-audience, berita/artikel, galeri, prestasi, pesan masuk |
| — | Laporan | 8 laporan (anggota, pengurus, program kerja, kegiatan, absensi, keuangan, surat, inventaris) tampil di layar + **ekspor PDF & Excel** |
| — | Pengaturan (Super Admin) | branding, logo/favicon, warna tema, kontak, periode aktif, publikasi halaman |
| — | Pengguna & Role (Super Admin) | buat akun, aktif/non-aktif, atur permission per role |

## 6. Hak akses (RBAC)

- 10 role sistem + permission tersimpan di tabel `permissions`, `permission_role`, `role_user`.
- Enforcement **di server**: rute dibungkus middleware `permission:<slug>`, `role:<code>`, `active`; `Gate::before` memberi keistimewaan hanya untuk Super Admin. Menyembunyikan menu di sidebar bukan merupakan mekanisme keamanan.
- Role **Anggota** hanya memegang `dashboard.view, announcements.view, aspirations.view, events.view, meetings.view, tasks.view` — itulah alasan akun anggota diarahkan ke `/member`, bukan `/admin`.
- Akun `is_active = false` langsung dikeluarkan dari sesi.
- Permission Super Admin tidak boleh dikosongkan (divalidasi agar papan admin tidak terkunci).

## 7. Animasi & aksesibilitas

- Transisi halaman: konten pudar → tirai menutup → URL berpindah → tirai dibuka → konten pudar masuk (GSAP). Tautan tetap dapat **Back/Forward**: state perpindahan disimpan di `sessionStorage` dan dikembalikan pada event `pageshow` (bfcache).
- Reveal saat scroll (`ScrollTrigger`, sekali jalan), hover kartu, lightbox galeri, loader logo.
- `prefers-reduced-motion: reduce` mematikan animasi, loader, dan smooth-scroll.
- Animasi hanya memakai `transform`/`opacity`; gambar pakai `loading="lazy"`; seluruh konten tetap terbaca dan dapat dipakai tanpa JavaScript.

## 8. Keamanan

- CSRF pada semua form, password di-*hash* bcrypt, sesi database.
- Validasi server-side untuk setiap input; pesan bahasa Indonesia; proteksi SQL injection lewat query builder/Eloquent.
- Upload: whitelist mime + batas ukuran per jenis (`FileStorage::validationRules()`), nama file acak, berkas internal disimpan di disk `local` dan hanya diakses controller ber-permission.
- **SVG dibersihkan saat disimpan** (`FileStorage::sanitizeSvg`): elemen `<script>`, `<foreignObject>`, `<use>`, atribut `on*`, dan referensi eksternal dihapus sebelum file ditulis.
- Pesan masuk & aspirasi: honeypot `website` + `throttle:5,1`. Aspirasi anonim menyimpan `name`, `email`, `ip_address`, `member_id` sebagai `NULL`.
- Artikel dengan `published_at` di masa depan tidak dapat dibuka langsung lewat URL (404), meskipun statusnya `published`.
- Audit log (`audit()`) mencatat login, perubahan data, ekspor, dan unggah berkas.

## 9. Struktur project

```
app/
  Http/Controllers/Public/     controller website publik
  Http/Controllers/Admin/      controller sistem manajemen
  Http/Controllers/Member/     area terbatas anggota
  Http/Middleware/             EnsurePermission, EnsureRole, EnsureActiveAccount, ShareGlobalViewData
  Models/                      52 model Eloquent (soft delete pada data induk)
  Services/                    FileStorage, QrCodeService, LetterNumberService, NotificationService
  Support/                     ReportData, StatusLabel, Permissions, AudienceResolver, Html, helpers
bootstrap/app.php              daftar route file + alias middleware
config/                        app, auth, database, dompdf (ekspor PDF), filesystems, session, dll.
database/migrations/           8 file, urutan: users → rbac → organisasi → program/kegiatan →
                               administrasi → keuangan/inventaris → konten publik → sistem
database/seeders/              RolePermission, Setting, SuperAdmin, DemoData
resources/sass/                admin.scss, public.scss (Bootstrap 5 + tema HMIF)
resources/js/                  public.js (GSAP/Lenis), admin.js, bootstrap.js
resources/views/
  layouts/                     public.blade.php, admin.blade.php, member.blade.php, auth.blade.php
  public/ partials/ components/ admin/ member/ reports/ auth/ notifications/
routes/                        web.php (auth), public.php, admin.php, member.php
tests/Feature  tests/Unit      60 pengujian (lihat bagian 11)
docs/                          database-schema.md, conventions.md
```

## 10. Mengubah data contoh menjadi data asli

1. Login Super Admin → **Pengaturan**: nama, tagline, logo, favicon, warna tema, kontak, tautan sosial, dan periode kepengurusan aktif.
2. **Anggota** → impor Excel daftar anggota, lalu **Pengguna** untuk membuat akun login pengurus.
3. **Periode & Kepengurusan** → buat periode, isi departemen/divisi, jabatan, dan penugasan. Bagan struktur di website otomatis mengikuti periode aktif.
4. **Konten Website** → berita, galeri, prestasi, program kerja, kegiatan (centang *publikasi* bila ingin tampil).
5. Hapus data contoh: `DemoDataSeeder` hanya dipanggil saat `php artisan migrate --seed`. Untuk basis data bersih, jalankan `php artisan migrate:fresh` lalu seed terpisah:
   ```bash
   php artisan db:seed --class=RolePermissionSeeder
   php artisan db:seed --class=SettingSeeder
   php artisan db:seed --class=SuperAdminSeeder
   ```

## 11. Pengujian

```bash
php artisan test
```

Suite memakai SQLite in-memory (`phpunit.xml`), jadi tidak menyentuh database MySQL development. Kondisi saat laporan ini ditulis: **60 pengujian, 530 assertion, seluruhnya lulus.**

| Berkas | Yang dijaga |
| --- | --- |
| `tests/Feature/AccessControlTest.php` | tamu ditolak, anggota vs bendahara vs Super Admin, akun non-aktif keluar, permission role inti tidak boleh dikosongkan |
| `tests/Feature/PublicSiteTest.php` | nama site dari pengaturan, artikel publik/draf/terjadwal, filter galeri, pencarian berita, form kontak + honeypot |
| `tests/Feature/AspirationPrivacyTest.php` | aspirasi anonim tidak menyimpan identitas, layar admin tidak membocorkannya, validasi honeypot & panjang isi |
| `tests/Feature/PeriodHistoryTest.php` | aktivasi periode tidak menghapus/menimpa data periode lama, hanya satu periode aktif, periode non-draft tidak dapat dihapus |
| `tests/Feature/PengaturanTest.php` | layar pengaturan, simpan `site_name` langsung terlihat di beranda, validasi & sanitasi unggah logo |
| `tests/Feature/SvgUploadSanitizingTest.php` | SVG di-strip dari skrip/handler/referensi eksternal, file bukan SVG ditolak |
| `tests/Feature/ExampleTest.php` | sapuan 12 rute publik harus 200 |
| `tests/Unit/*` | label status Indonesia, format sel laporan (rupiah/persen/badge), aturan validasi upload |

Klik-manual yang masih disarankan setelah mengubah data: transisi halaman & Back, menu mobile (sentuh 44px), lightbox galeri, ekspor PDF/Excel, dan scan QR absensi.

## 12. Catatan teknis

- `ShareGlobalViewData` (middleware di grup `web`) mengirim `$site` (pengaturan) dan `$activePeriod` ke setiap view — karena itu pengujian HTTP butuh tabel `settings` dan `management_periods` yang sudah dimigrasi.
- Cache pengaturan memakai `cache()->rememberForever('settings.all')` dan di-*flush* setiap `Setting::set()`/`Setting::flush()`. Bila mengubah `.env` atau config: `php artisan config:clear`.
- Tanggal & nama bulan di laporan memakai `App\Support\ReportData::MONTHS` (Bahasa Indonesia) karena `APP_LOCALE` bawaan project ini `en`.
- Berkas hasil unggahan berada di `storage/app/public`; `php artisan storage:link` wajib dijalankan sekali.
- Gaya kode mengikuti preset Laravel dengan penyesuaian project (concat berpaut spasi, `! $x`, tanpa trailing comma wajib) — lihat `pint.json`; periksa dengan `vendor/bin/pint --test`.

## 13. Performa & produksi

Pengukuran pada server development (`php artisan serve`, MySQL lokal, tanpa OPcache): 0,23–0,32 detik per halaman publik dan `/admin`.

Sebelum naik ke produksi:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
php artisan migrate --force && php artisan db:seed --force
php artisan storage:link
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
```

Lalu di web server: aktifkan `APP_ENV=production`, `APP_DEBUG=false`, compress/gzip untuk `*.css|*.js|*.svg`, dan `Cache-Control: public, max-age=31536000, immutable` untuk folder `public/build` (nama berkas sudah berisi hash). Ganti `HMIF_SUPER_ADMIN_PASSWORD` dan password akun demo sebelum data asli masuk.
