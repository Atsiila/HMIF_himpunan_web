@php
    $totalChecked = 0;
    foreach ($matrix as $items) {
        foreach ($items as $item) {
            if ($item['checked']) {
                $totalChecked++;
            }
        }
    }
@endphp

<x-admin.card title="Hak Akses per Modul"
    :actions="$totalChecked . ' permission dipilih'">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <button type="button" class="btn btn-sm btn-outline-primary" data-check-all="1">
            <i class="bi bi-check2-all"></i> Pilih semua
        </button>
        <button type="button" class="btn btn-sm btn-light" data-check-all="0">
            <i class="bi bi-x-lg"></i> Kosongkan
        </button>
        <span class="small text-secondary">
            Klik judul modul untuk membuka atau menutup daftar permission-nya.
        </span>
    </div>

    @if (empty($matrix))
        <p class="small text-danger mb-0">Belum ada baris <code>permissions</code> di basis data, sehingga grid
            hak akses tidak dapat ditampilkan.</p>
    @else
        <div class="accordion" id="permissionAccordion">
            @foreach ($matrix as $module => $items)
                @php
                    $checkedInModule = collect($items)->where('checked', true)->count();
                    $collapseId = 'perm-'.Str::slug((string) $module, '_');
                @endphp

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}" aria-expanded="false">
                            <span class="small fw-semibold">{{ $module }}</span>
                            <span class="badge badge-soft-primary ms-2">{{ $checkedInModule }}/{{ count($items) }}</span>
                        </button>
                    </h2>

                    <div id="{{ $collapseId }}" class="accordion-collapse collapse" data-bs-parent="#permissionAccordion">
                        <div class="accordion-body py-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-secondary">Slug di belakang tiap nama permission.</span>
                                <button type="button" class="btn btn-sm btn-light" data-module-toggle="{{ $collapseId }}">
                                    <i class="bi bi-ui-checks"></i> Balik pilihan modul ini
                                </button>
                            </div>

                            <div class="row g-2" data-module="{{ $collapseId }}">
                                @foreach ($items as $item)
                                    <div class="col-12 col-md-6 col-xl-4">
                                        <label class="d-flex align-items-start gap-2 small border rounded p-2 h-100">
                                            <input class="form-check-input mt-1 perm-box" type="checkbox"
                                                   name="permissions[]" value="{{ $item['id'] }}"
                                                   id="perm-{{ $item['id'] }}" @checked($item['checked'])>
                                            <span class="lh-sm">
                                                <span class="d-block">{{ $item['name'] }}</span>
                                                <code class="text-secondary">{{ $item['slug'] }}</code>
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @error('permissions')
        <div class="text-danger small mt-2">{{ $message }}</div>
    @enderror
</x-admin.card>
