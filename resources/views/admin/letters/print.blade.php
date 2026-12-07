{{-- Lembar cetak surat keluar (DomPDF). Tidak memakai layout admin: tanpa sidebar. --}}
@php
    $logoSrc = $logo ? 'file:///' . str_replace('\\', '/', $logo) : null;
    $tanggalSurat = $letter->letter_date?->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat {{ $letter->letter_number }}</title>
    <style>
        @page { margin: 22mm 20mm 18mm 20mm; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11.5pt; color: #111; }
        .kop { width: 100%; border-bottom: 3px double #1e4fd6; padding-bottom: 8px; }
        .kop td { vertical-align: middle; }
        .logo { width: 74px; height: 74px; }
        .nama { font-size: 16pt; font-weight: bold; letter-spacing: .5px; color: #0b1533; }
        .singkat { font-size: 10pt; color: #1e4fd6; font-weight: bold; }
        .alamat { font-size: 8.5pt; color: #444; line-height: 1.35; }
        .nomor-table { width: 100%; margin-top: 14px; font-size: 10.5pt; }
        .nomor-table td { padding: 1px 0; vertical-align: top; }
        .judul { text-align: center; margin: 18px 0 4px; }
        .judul .perihal { font-weight: bold; text-decoration: underline; }
        .judul .nomor { font-size: 10pt; color: #333; }
        .garis { border-bottom: 1px solid #000; width: 240px; margin: 2px auto 16px; }
        .isi { text-align: justify; line-height: 1.6; }
        .sisi { width: 100%; margin-top: 24px; }
        .ttd { width: 50%; vertical-align: top; }
        .ttd-block { text-align: left; padding-left: 20px; }
        .space { height: 78px; }
        .nama-ttd { font-weight: bold; text-decoration: underline; }
        .kecil { font-size: 8.5pt; color: #555; }
        .lampiran { margin-top: 18px; font-size: 9pt; color: #555; border-top: 1px dashed #bbb; padding-top: 6px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td width="90">
                @if ($logoSrc)
                    <img class="logo" src="{{ $logoSrc }}" alt="logo">
                @endif
            </td>
            <td>
                <div class="nama">{{ strtoupper((string) $shortName ?: 'HMIF') }} — {{ $organization }}</div>
                <div class="singkat">{{ $tagline }}</div>
                <div class="alamat">
                    @if ($address) Sekretariat: {{ $address }}<br>@endif
                    @if ($email) Email: {{ $email }}@if ($phone) · Telp/WhatsApp: {{ $phone }}@endif @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="judul">
        <div class="nomor">Nomor: {{ $letter->letter_number }}</div>
        <div class="perihal">{{ $letter->subject }}</div>
    </div>
    <div class="garis"></div>

    <table class="nomor-table">
        <tr>
            <td width="90">Kepada Yth.</td>
            <td>: {{ $letter->recipient }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td>: {{ $tanggalSurat }}</td>
        </tr>
        @if ($letter->category)
            <tr>
                <td>Kategori</td>
                <td>: {{ $letter->category->name }} ({{ $letter->category->code }})</td>
            </tr>
        @endif
        @if ($letter->program)
            <tr>
                <td>Program</td>
                <td>: {{ $letter->program->name }}</td>
            </tr>
        @endif
    </table>

    <p class="isi">Dengan hormat,</p>

    <div class="isi">
        {!! nl2br(e($letter->body ?: 'Isi surat belum ditulis. Silakan lengkapi naskah surat melalui menu Ubah.')) !!}
    </div>

    <table class="sisi">
        <tr>
            <td class="ttd">&nbsp;</td>
            <td class="ttd">
                <div class="ttd-block">
                    <div>{{ $organization }}</div>
                    <div class="kecil">{{ $signerJabatan ?: 'Pengurus' }}</div>
                    <div class="space"></div>
                    <div class="nama-ttd">{{ $letter->signer?->full_name ?: '(…………………………………)' }}</div>
                    @if ($letter->signer)
                        <div class="kecil">NIM. {{ $letter->signer->nim }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    @if ($letter->file_path)
        <div class="lampiran">
            Lampiran tersimpan pada arsip internal organisasi dan dapat diunduh dari halaman surat keluar sistem.
        </div>
    @endif

    <div class="lampiran">
        Dokumen dicetak dari HMIF Management System pada {{ now()->translatedFormat('d F Y H:i') }}.
    </div>
</body>
</html>
