@props(['label', 'value', 'icon' => 'bi-graph-up', 'tone' => 'primary', 'hint' => null])

@php
    $tones = [
        'primary' => '#1e4fd6',
        'success' => '#10b981',
        'warning' => '#f59e0b',
        'danger' => '#ef4444',
        'info' => '#06b6d4',
        'navy' => '#0b1533',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'stat-tile h-100']) }}>
    <div class="tile-icon" style="background: {{ $tones[$tone] ?? $tones['primary'] }}">
        <i class="bi {{ $icon }}"></i>
    </div>
    <div>
        <div class="tile-value">{{ $value }}</div>
        <div class="tile-label">{{ $label }}</div>
        @if ($hint)<div class="tile-label">{{ $hint }}</div>@endif
    </div>
</div>
