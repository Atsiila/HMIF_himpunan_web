# Konvensi implementasi HMIF (dipakai semua modul)

Dokumen ini adalah kontrak bersama antara controller, view, dan layout. Ikuti persis supaya
modul yang dikerjakan terpisah tetap terasa seperti satu aplikasi.

## 1. Namespace & struktur

- Controller admin: `App\Http\Controllers\Admin\XController`, satu file per modul, Extend `App\Http\Controllers\Controller`.
- Controller area anggota: `App\Http\Controllers\Member\XController`.
- Controller website publik: `App\Http\Controllers\Public\XController`.
- View admin: `resources/views/admin/{modul}/{aksi}.blade.php` (`index`, `create`, `edit`, `show`).
- View anggota: `resources/views/member/{modul}/{aksi}.blade.php`.
- View publik: `resources/views/public/{halaman}.blade.php`; komponen publik di `resources/views/components/public/`.
- View PDF: `resources/views/reports/{nama}.blade.php` (layout `print`, tanpa sidebar).

## 2. Layout & komponen Blade yang sudah ada

Layout: `layouts.admin`, `layouts.member`, `layouts.public`, `layouts.auth`.

```blade
@extends('layouts.admin')
@section('title', 'Daftar Anggota')
@section('page_title', 'Anggota')          <!-- tampil di topbar -->
@section('content') ... @endsection
@push('scripts') ... @endpush
```

Komponen siap pakai (sudah dibuat, JANGAN menduplikasi):

| Komponen | Props |
| --- | --- |
| `<x-admin.header title="" subtitle="" back="">` + slot `@slot('actions')` | header halaman + tombol aksi |
| `<x-admin.card title="" actions="" bodyClass="admin-card-body">` | kartu; pakai `bodyClass="p-0"` untuk tabel flush |
| `<x-admin.stat label="" value="" icon="bi-people" tone="primary">` | tile statistik; tone: primary/success/warning/danger/info/navy |
| `<x-admin.empty icon="bi-inbox" title="" text="">` | keadaan kosong |
| `<x-form.input name label type value placeholder hint required col>` | input Bootstrap, `old()` + error otomatis |
| `<x-form.select name label options selected placeholder required hint col>` | `options` = array `value => label`; `placeholder => false` untuk tanpa opsi kosong |
| `<x-form.textarea name label value rows required hint col>` | textarea |
| `<x-form.file name label accept hint required preview>` | upload (label isi nama file otomatis via JS) |
| `<x-form.switch name label text checked>` | hidden `0` + checkbox `1` |
| `<x-status-badge status="ongoing">` | badge soft berwarna + label Indonesia, dipakai untuk status/enum |

Tabel selalu: `<div class="table-responsive"><table class="table table-hover align-middle mb-0">…</table></div>`
dan `{{ $collection->links() }}` di bawah kartu (paginator sudah Bootstrap 5).

## 3. Bahasa & format

- Seluruh label UI Bahasa Indonesia. Format tanggal `d F Y` / `d/m/Y H:i`, currency helper `rupiah($n)`.
- Data contoh / placeholder diberi kata "Contoh" atau keterangan placeholder — jangan mengarang data resmi HMIF.

## 4. Otorisasi

- Rute sudah dijaga middleware `permission:<slug>` (lihat `routes/admin.php`). Jangan melonggarkan rute.
- Di dalam controller, pakai `Gate::allows('slug')` / `$request->user()->hasPermission('slug')` hanya untuk
  memfilter data tambahan (mis. bendahara melihat seluruh keuangan, pengurus hanya melihat miliknya).
- Tombol aksi di view dibungkus `@permission('members.create') ... @endpermission` (direktif Blade sudah terdaftar),
  tetapi penyembunyian tombol BUKAN lapisan keamanan — middleware rute yang menjadi lapisannya.
- Dilarang menampilkan data internal (anggota, keuangan, surat) di rute publik.

## 5. Persistensi data periode

- `management_period_id` menandai kepemilikan data. Mengganti periode aktif hanya mengubah status
  `management_periods.status`; data lama TIDAK boleh dihapus/di-overwrite.
- Periode aktif diambil dari `ManagementPeriod::current()` (view global `$activePeriod`).
- Mutasi: simpan via `$model->save()`/`update()`, lalu `audit('create'|'update'|'delete', 'deskripsi singkat', $model);`

## 6. Upload berkas

`App\Services\FileStorage`:
- `FileStorage::validationRules('image'|'logo'|'document'|'evidence')` → array rule Laravel.
- `FileStorage::store($file, 'folder', 'image', 'public')` → path relatif; simpan ke kolom varchar.
- `FileStorage::delete($path)` untuk menghapus berkas lama saat replace.
- Disk `public` → konten website (`asset('storage/...')`). Disk `local` → dokumen internal sensitif yang hanya
  boleh disajikan lewat controller (mis. `DocumentController@download`, bukti transaksi) memakai
  `Storage::disk('local')->response($path)` atau `download()`.
- Kolom file di tabel: `file_path`, `evidence_path`, `photo`, `logo`, `image`, `avatar`.

## 7. Layanan yang sudah tersedia

- `App\Services\LetterNumberService::next(string $kodeKategori, ?CarbonInterface $tanggal = null): string`
  → `HMIF/001/XI/PDIC/2026`, anti balap (row lock).
- `App\Services\QrCodeService`: `payload(int $eventId, string $kode, string $secret)`, `verify(string $payload, string $secret): ?array`,
  `svg(string $text, int $size = 320)`, `dataUri(...)`.
- `App\Services\NotificationService`: `push($users, title, body, url, icon, type)` dan `usersWithPermission(...$slugs)`.
- Helper global: `setting('key', default)`, `setting_url('key', fallback)`, `rupiah()`, `audit()`.
- Model `Setting::get/set/url/cachedAll/flush`.

## 8. Ekspor

- PDF: `barryvdh/laravel-dompdf` → `Pdf::loadView('reports.member', compact('rows'))->setPaper('a4','landscape')->download('nama.pdf')`.
- Excel: `maatwebsite/excel` → class `App\Exports\XxxExport` dari `query()`/`collection()` + `WithHeadings`,
  dipanggil `Excel::download(new AnggotaExport($query), 'anggota.xlsx')`.
- Impor: `App\Imports\AnggotaImport` dengan `ToModel`/`SkipsOnFailure`.

## 9. Aturan kerja agen

- Jangan menjalankan `migrate`, `migrate:fresh`, atau `db:seed` (database sudah terisi data contoh).
- Jangan mengubah file di luar daftar yang ditugaskan; kalau butuh kolom/baris baru, tulis di laporan, jangan edit migrasi.
- Setiap file PHP harus lolos `php -l`. Setiap view harus memakai komponen di §2, bukan HTML acak-acakan.
- Jangan meninggalkan TODO/kerangka kosong: setiap metode rute yang ditugaskan harus berfungsi penuh.
- Verifikasi akhir: `php artisan route:list` dan muat halaman dengan `php artisan serve` bila diminta.
