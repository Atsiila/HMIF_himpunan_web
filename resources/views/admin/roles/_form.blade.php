@php $isEdit = $role->exists; @endphp

@if (! $isEdit)
    <form method="POST" action="{{ route('admin.roles.store') }}">
        @csrf

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                @include('admin.roles._identity')

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save"></i> Simpan role
                    </button>
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-light btn-sm">Batal</a>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                @include('admin.roles._permission-grid')
            </div>
        </div>
    </form>
@else
    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                @csrf
                @method('PUT')

                @include('admin.roles._identity')

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save"></i> Simpan identitas
                    </button>
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-light btn-sm">Kembali</a>
                </div>
            </form>

            @unless ($role->is_system)
                <x-admin.card title="Hapus Role" class="mt-3">
                    <p class="small text-secondary">
                        Role hanya bisa dihapus bila tidak lagi dipakai satu akun pun. Permission yang terpasang akan
                        dilepas lebih dahulu.
                    </p>
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-delete-url="{{ route('admin.roles.destroy', $role) }}"
                            data-delete-name="role {{ $role->name }}">
                        <i class="bi bi-trash"></i> Hapus role
                    </button>
                </x-admin.card>
            @endunless
        </div>

        <div class="col-12 col-lg-8">
            <form method="POST" action="{{ route('admin.roles.permissions', $role) }}">
                @csrf
                @method('PUT')

                @include('admin.roles._permission-grid')

                <div class="alert alert-light border small mt-3 mb-0">
                    <i class="bi bi-lightning-charge"></i>
                    Menyimpan hak akses akan langsung menyegarkan cache permission
                    {{ $role->users()->count() }} akun pada role ini.
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-shield-check"></i> Simpan hak akses
                    </button>
                    <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-light btn-sm">Muat ulang</a>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
    <script>
        (function () {
            const boxes = () => Array.from(document.querySelectorAll('.perm-box'));

            document.querySelectorAll('[data-check-all]').forEach((button) => {
                button.addEventListener('click', () => {
                    const checked = button.getAttribute('data-check-all') === '1';
                    boxes().forEach((box) => { box.checked = checked; });
                });
            });

            document.querySelectorAll('[data-module-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const wrapper = document.querySelector('[data-module="' + button.getAttribute('data-module-toggle') + '"]');
                    if (!wrapper) return;
                    wrapper.querySelectorAll('.perm-box').forEach((box) => { box.checked = !box.checked; });
                });
            });
        })();
    </script>
@endpush
