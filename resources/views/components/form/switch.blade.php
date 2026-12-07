@props(['name', 'label' => null, 'checked' => false, 'text' => null, 'col' => null])

<div class="{{ $col ?: 'mb-3' }}">
    <div class="form-check form-switch">
        <input type="hidden" name="{{ $name }}" value="0">
        <input class="form-check-input" type="checkbox" role="switch" id="{{ $name }}" name="{{ $name }}" value="1"
            @checked(old($name, $checked)) {{ $attributes }}>
        <label class="form-check-label" for="{{ $name }}">{{ $text ?: $label }}</label>
    </div>
    @if ($label && $text)
        <div class="form-text small">{{ $label }}</div>
    @endif
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
