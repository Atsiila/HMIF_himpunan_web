@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'required' => false,
    'col' => null,
])

@php $old = old($name, $value); @endphp

<div class="{{ $col ?: 'mb-3' }}">
    @if ($label)
        <label for="{{ $name }}" class="form-label small fw-semibold">
            {{ $label }}@if ($required)<span class="text-danger"> *</span>@endif
        </label>
    @endif
    <input
        type="{{ $type }}"
        id="{{ $name }}"
        name="{{ $name }}"
        value="{{ $old }}"
        placeholder="{{ $placeholder }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'form-control ' . ($errors->has($name) ? 'is-invalid' : '')]) }}>
    @if ($hint)<div class="form-text small">{{ $hint }}</div>@endif
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
