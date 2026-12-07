@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => '— Pilih —',
    'required' => false,
    'hint' => null,
    'col' => null,
])

@php $old = old($name, $selected); @endphp

<div class="{{ $col ?: 'mb-3' }}">
    @if ($label)
        <label for="{{ $name }}" class="form-label small fw-semibold">
            {{ $label }}@if ($required)<span class="text-danger"> *</span>@endif
        </label>
    @endif
    <select id="{{ $name }}" name="{{ $name }}" @if ($required) required @endif {{ $attributes }}
        class="form-select {{ $errors->has($name) ? 'is-invalid' : '' }}">
        @if ($placeholder !== false)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) $old === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($hint)<div class="form-text small">{{ $hint }}</div>@endif
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
