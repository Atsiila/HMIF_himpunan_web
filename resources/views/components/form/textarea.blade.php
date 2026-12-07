@props(['name', 'label' => null, 'value' => null, 'rows' => 4, 'required' => false, 'hint' => null, 'col' => null])

<div class="{{ $col ?: 'mb-3' }}">
    @if ($label)
        <label for="{{ $name }}" class="form-label small fw-semibold">
            {{ $label }}@if ($required)<span class="text-danger"> *</span>@endif
        </label>
    @endif
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'form-control ' . ($errors->has($name) ? 'is-invalid' : '')]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<div class="form-text small">{{ $hint }}</div>@endif
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
