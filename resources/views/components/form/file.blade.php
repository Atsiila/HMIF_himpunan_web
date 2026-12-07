@props(['name', 'label' => null, 'accept' => null, 'hint' => null, 'required' => false, 'col' => null, 'preview' => null])

<div class="{{ $col ?: 'mb-3' }}">
    @if ($label)
        <label for="{{ $name }}" class="form-label small fw-semibold">
            {{ $label }}@if ($required)<span class="text-danger"> *</span>@endif
        </label>
    @endif
    <div class="file-drop">
        <input type="file" class="form-control" id="{{ $name }}" name="{{ $name }}"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($required) required @endif {{ $attributes }}>
        @if ($preview)
            <div class="small text-secondary mt-1">File saat ini: <a href="{{ $preview }}" target="_blank">{{ basename($preview) }}</a></div>
        @endif
    </div>
    @if ($hint)<div class="form-text small">{{ $hint }}</div>@endif
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
