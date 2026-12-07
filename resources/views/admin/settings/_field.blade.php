@php
    // Nama field memakai sintaks array (settings[key]) agar PHP mengirim nested array,
    // tetapi old() & error bag harus dipanggil dengan notasi titik (settings.key).
    $errorKey = 'settings.'.$row->key;
    $current = old($errorKey, $row->value);
    $fieldId = 'setting-'.Str::slug($row->key, '_');
    $isPublic = (bool) $row->is_public;
@endphp

<div class="mb-3">
    <label for="{{ $fieldId }}" class="form-label small fw-semibold d-flex flex-wrap align-items-center gap-2">
        <span>{{ $row->label ?? Str::headline($row->key) }}</span>
        <span class="badge {{ $isPublic ? 'badge-soft-info' : 'text-bg-light' }}">{{ $isPublic ? 'Publik' : 'Internal' }}</span>
        <code class="small text-secondary fw-normal">{{ $row->key }}</code>
    </label>

    @if ($row->type === 'textarea')
        <textarea id="{{ $fieldId }}" name="settings[{{ $row->key }}]" rows="3"
                  class="form-control {{ $errors->has($errorKey) ? 'is-invalid' : '' }}">{{ $current }}</textarea>

    @elseif ($row->type === 'boolean')
        <div class="form-check form-switch mb-0">
            <input type="hidden" name="settings[{{ $row->key }}]" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="{{ $fieldId }}"
                   name="settings[{{ $row->key }}]" value="1" @checked(filter_var($current, FILTER_VALIDATE_BOOLEAN))>
            <label class="form-check-label small" for="{{ $fieldId }}">
                {{ filter_var($current, FILTER_VALIDATE_BOOLEAN) ? 'Tampil / aktif' : 'Sembunyi / nonaktif' }}
            </label>
        </div>

    @elseif ($row->type === 'select')
        @php
            // options bisa berupa list ["a","b"] maupun map {"a":"Label A"}
            $options = $row->options ?? [];
        @endphp
        <select id="{{ $fieldId }}" name="settings[{{ $row->key }}]"
                class="form-select {{ $errors->has($errorKey) ? 'is-invalid' : '' }}">
            <option value="">— Belum dipilih —</option>
            @foreach ($options as $valueKey => $optionText)
                @php $optionValue = is_string($valueKey) ? $valueKey : $optionText; @endphp
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>
                    {{ $optionText }}
                </option>
            @endforeach
        </select>

    @elseif ($row->type === 'color')
        <div class="input-group">
            <span class="input-group-text p-2">
                <input type="color" class="form-control form-control-color border-0 p-0 bg-transparent"
                       value="{{ preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $current) ? $current : '#000000' }}"
                       aria-hidden="true" tabindex="-1"
                       onchange="document.getElementById('{{ $fieldId }}').value = this.value;">
            </span>
            <input type="text" id="{{ $fieldId }}" name="settings[{{ $row->key }}]"
                   value="{{ $current }}" maxlength="7" placeholder="#2f81fd"
                   class="form-control text-uppercase {{ $errors->has($errorKey) ? 'is-invalid' : '' }}">
        </div>
        <div class="form-text small">Format warna heksadesimal, contoh: <code>#2F81FD</code>.</div>

    @elseif ($row->type === 'image')
        <div class="input-group">
            <input type="text" id="{{ $fieldId }}" name="settings[{{ $row->key }}]" value="{{ $current }}"
                   class="form-control form-control-sm {{ $errors->has($errorKey) ? 'is-invalid' : '' }}">
            @if ($current)
                <span class="input-group-text"><img src="{{ \App\Models\Setting::url($row->key) }}" alt=""
                                                    style="max-height: 24px;"></span>
            @endif
        </div>
        <div class="form-text small">Path berkas; untuk logo &amp; favicon gunakan panel unggah di atas.</div>

    @else
        <input type="text" id="{{ $fieldId }}" name="settings[{{ $row->key }}]" value="{{ $current }}"
               class="form-control {{ $errors->has($errorKey) ? 'is-invalid' : '' }}"
               placeholder="{{ $row->label }}">
    @endif

    @error($errorKey)
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>
