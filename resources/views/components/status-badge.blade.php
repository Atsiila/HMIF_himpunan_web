@props(['status', 'label' => null])

@php
    // Label & tone status diambil dari satu sumber: App\Support\StatusLabel.
    $tone = \App\Support\StatusLabel::tone($status);
    $text = \App\Support\StatusLabel::text($status);
@endphp

<span {{ $attributes->merge(['class' => 'badge badge-soft-' . $tone]) }}>
    {{ $label ?? $text }}
</span>
