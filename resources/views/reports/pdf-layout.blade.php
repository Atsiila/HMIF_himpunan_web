<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Laporan HMIF' }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        * { font-family: "DejaVu Sans", Arial, sans-serif; }
        body { font-size: 9pt; color: #111; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .kop td { border: 0; padding: 4px 6px; vertical-align: middle; }
        .kop .nama { font-size: 14pt; font-weight: bold; letter-spacing: .5px; }
        .kop .slogan { font-size: 9.5pt; font-style: italic; }
        .kop .kontak { font-size: 8pt; color: #444; }
        .garis { border-bottom: 2px solid #111; margin: 6px 0 12px 0; }
        h1 { font-size: 12pt; text-align: center; margin: 0 0 2px 0; text-transform: uppercase; }
        .sub { text-align: center; font-size: 9pt; color: #444; margin-bottom: 10px; }
        .meta { font-size: 8pt; color: #444; margin-bottom: 8px; }
        .meta span { margin-right: 14px; }
        .list { width: auto; margin-bottom: 10px; }
        .list td { border: 0; padding: 1px 10px 1px 0; font-size: 8.5pt; }
        .list .label { color: #555; }
        .list .value { font-weight: bold; }
        .data th { background: #eef2ff; border: 1px solid #b6c2e2; padding: 4px 5px; font-size: 8pt; text-align: left; }
        .data td { border: 1px solid #d5dbe8; padding: 3px 5px; font-size: 8pt; }
        .data .num { text-align: right; }
        .data tr:nth-child(even) td { background: #f8fafc; }
        .tfoot { font-size: 7.5pt; color: #666; margin-top: 8px; }
        .sign { margin-top: 22px; font-size: 8.5pt; }
        .sign td { border: 0; padding: 4px 10px; vertical-align: top; width: 50%; }
        .sign .line { margin-top: 46px; border-top: 1px solid #111; padding-top: 2px; }
        .sign .role { color: #555; }
        .empty { padding: 14px; border: 1px dashed #aaa; text-align: center; color: #666; font-size: 8.5pt; }
    </style>
</head>
<body>
    @yield('content')
</body>
</html>
