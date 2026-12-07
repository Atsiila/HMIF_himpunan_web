@permission('management.manage')
    <div class="modal fade" id="tiersModal" tabindex="-1" aria-labelledby="tiersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title h6 mb-0" id="tiersModalLabel">Kelola Tingkat Jabatan</h5>
                        <div class="small text-secondary">Tambah, ubah nama/urutan, atau hapus tingkat jabatan yang muncul pada pilihan form.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    {{-- Form tambah tingkat jabatan baru --}}
                    <form method="POST" action="{{ route('admin.management.tiers.store') }}" class="border rounded-3 p-3 mb-4 bg-light bg-opacity-50">
                        @csrf
                        <div class="small fw-semibold mb-2 text-primary"><i class="bi bi-plus-circle me-1"></i>Tambah Tingkat Jabatan Baru</div>
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-5">
                                <label class="form-label small mb-1" for="new_tier_name">Nama tingkat jabatan <span class="text-danger">*</span></label>
                                <input type="text" id="new_tier_name" name="name" class="form-control form-control-sm"
                                       placeholder="Contoh: Dewan Penasihat, Sekretaris Umum" required maxlength="120">
                            </div>
                            <div class="col-4 col-md-2">
                                <label class="form-label small mb-1" for="new_tier_order">Urutan</label>
                                <input type="number" id="new_tier_order" name="sort_order" class="form-control form-control-sm"
                                       value="{{ ($tierRows->max('sort_order') ?? 0) + 1 }}" min="0" max="9999">
                            </div>
                            <div class="col-8 col-md-3">
                                <div class="form-check form-check-sm">
                                    <input class="form-check-input" type="checkbox" value="1" id="new_tier_core" name="is_core">
                                    <label class="form-check-label small" for="new_tier_core">Jabatan Inti</label>
                                </div>
                                <div class="form-check form-check-sm">
                                    <input class="form-check-input" type="checkbox" value="1" id="new_tier_single" name="is_single_holder">
                                    <label class="form-check-label small" for="new_tier_single">1 Pemegang</label>
                                </div>
                            </div>
                            <div class="col-12 col-md-2 d-grid">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="bi bi-plus-lg"></i> Tambah
                                </button>
                            </div>
                        </div>
                    </form>

                    {{-- Daftar & edit inline tingkat jabatan --}}
                    <div class="small fw-semibold mb-2">Daftar Tingkat Jabatan ({{ $tierRows->count() }})</div>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($tierRows as $tier)
                            <div class="border rounded-3 p-2 px-3">
                                <form method="POST" action="{{ route('admin.management.tiers.update', $tier) }}" class="row g-2 align-items-center">
                                    @csrf
                                    @method('PUT')
                                    <div class="col-12 col-md-4">
                                        <input type="text" name="name" value="{{ $tier->name }}" class="form-control form-control-sm fw-semibold" required maxlength="120" aria-label="Nama tingkat {{ $tier->name }}">
                                        <div class="text-secondary" style="font-size:.68rem">
                                            kode: <code>{{ $tier->slug }}</code> · {{ $tier->positions_count }} jabatan
                                        </div>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <input type="number" name="sort_order" value="{{ $tier->sort_order }}" class="form-control form-control-sm" min="0" max="9999" aria-label="Urutan">
                                    </div>
                                    <div class="col-8 col-md-3">
                                        <div class="form-check form-check-sm mb-0">
                                            <input class="form-check-input" type="checkbox" value="1" id="tier_core_{{ $tier->id }}" name="is_core" @checked($tier->is_core)>
                                            <label class="form-check-label small" for="tier_core_{{ $tier->id }}">Inti</label>
                                        </div>
                                        <div class="form-check form-check-sm mb-0">
                                            <input class="form-check-input" type="checkbox" value="1" id="tier_single_{{ $tier->id }}" name="is_single_holder" @checked($tier->is_single_holder)>
                                            <label class="form-check-label small" for="tier_single_{{ $tier->id }}">1 Pemegang</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-3 d-flex justify-content-end gap-1">
                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="Simpan perubahan">
                                            <i class="bi bi-check-lg"></i> Simpan
                                        </button>
                                        @if ($tier->positions_count === 0)
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus tingkat"
                                                    data-delete-url="{{ route('admin.management.tiers.destroy', $tier) }}"
                                                    data-delete-name="tingkat jabatan {{ $tier->name }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-light border text-secondary" disabled title="Sedang dipakai {{ $tier->positions_count }} jabatan">
                                                <i class="bi bi-lock"></i>
                                            </button>
                                        @endif
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endpermission
