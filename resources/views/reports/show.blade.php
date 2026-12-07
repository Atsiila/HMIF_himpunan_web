@extends('reports.pdf-layout')

@php
    /** @var array $report */
    $logoValue = \App\Models\Setting::get('site_logo');
    $logoPath = $logoValue && str_starts_with((string) $logoValue, 'http')
        ? $logoValue
        : ($logoValue ? storage_path('app/public/' . ltrim((string) $logoValue, '/')) : public_path('images/logo-placeholder.svg'));
    $logoReady = is_string($logoPath) && (str_starts_with($logoPath, 'http') || file_exists($logoPath));

    $numericTypes = ['money', 'number', 'percent'];
@endphp

@section('content')
    {{-- Kop surat dari pengaturan situs --}}
    <table class="kop">
        <tr>
            <td style="width:78px">
                @if ($logoReady)
                    <img src="{{ $logoPath }}" alt="logo" width="66" height="66">
                @endif
            </td>
            <td>
                <div class="nama">{{ \App\Models\Setting::get('site_name', 'Himpunan Mahasiswa Teknik Informatika') }}</div>
                <div class="slogan">{{ \App\Models\Setting::get('site_tagline', '') }}</div>
                <div class="kontak">
                    {{ \App\Models\Setting::get('site_address', '') }}
                    @if (\App\Models\Setting::get('site_email'))
                        · Email: {{ \App\Models\Setting::get('site_email') }}
                    @endif
                    @if (\App\Models\Setting::get('site_phone'))
                        · Telp: {{ \App\Models\Setting::get('site_phone') }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="garis"></div>

    <h1>{{ $report['title'] }}</h1>
    <div class="sub">{{ $report['subtitle'] ?? '' }}</div>

    <div class="meta">
        <span><strong>Dicetak:</strong> {{ $generatedAt->format('d/m/Y H:i') }}</span>
        <span><strong>Oleh:</strong> {{ $user->name }} ({{ $user->role_label }})</span>
        @if (! empty($report['filters']['period_id']))
            <span><strong>ID periode:</strong> {{ $report['filters']['period_id'] }}</span>
        @endif
    </div>

    @if (count($report['meta'] ?? []))
        <table class="list">
            @foreach (collect($report['meta'])->chunk(2) as $chunk)
                <tr>
                    @foreach ($chunk as $item)
                        <td class="label">{{ $item['label'] }}:</td>
                        <td class="value">{{ $item['value'] }}</td>
                    @endforeach
                    @if ($chunk->count() < 2)
                        <td></td><td></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    @if (count($report['rows']))
        <table class="data">
            <thead>
                <tr>
                    <th style="width:22px">#</th>
                    @foreach ($report['columns'] as $column)
                        <th @if (in_array($column['type'] ?? 'text', $numericTypes, true)) class="num" @endif>
                            {{ $column['label'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $index => $row)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        @foreach ($report['columns'] as $column)
                            @php $value = \App\Support\ReportData::render($column, $row[$column['key']] ?? null); @endphp
                            <td @if (in_array($column['type'] ?? 'text', $numericTypes, true)) class="num" @endif>
                                {{ $value }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty">Tidak ada data untuk saringan ini.</div>
    @endif

    <div class="tfoot">
        Dokumen ini dihasilkan otomatis oleh HMIF Management System. Total baris: {{ count($report['rows']) }}.
    </div>

    {{-- Blok tanda tangan --}}
    <table class="sign">
        <tr>
            <td>
                <div class="role">Mengetahui,</div>
                <div class="role">{{ $signers['ketua']['role'] ?? 'Ketua Umum' }}</div>
                <div class="line">{{ $signers['ketua']['name'] ?? '(................................)' }}</div>
            </td>
            <td>
                <div class="role">&nbsp;</div>
                <div class="role">{{ $signers['sekretaris']['role'] ?? 'Sekretaris Umum' }}</div>
                <div class="line">{{ $signers['sekretaris']['name'] ?? '(................................)' }}</div>
            </td>
        </tr>
    </table>
@endsection
