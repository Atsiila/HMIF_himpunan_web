@php $isEdit = $role->exists; @endphp

<x-admin.card title="Identitas Role">
    <x-form.input name="name" label="Nama role" col="mb-3" required
                  :value="$role->name" placeholder="Contoh: Koordinator Departemen"/>

    @if ($isEdit)
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="code">Kode role</label>
            <input type="text" id="code" value="{{ $role->code }}" class="form-control" disabled>
            <div class="form-text small">Kode tidak dapat diubah setelah role dibuat karena dipakai sistem.</div>
        </div>
    @else
        <x-form.input name="code" label="Kode role" col="mb-3" required
                      placeholder="koordinator-loka" hint="Huruf kecil, angka, dan tanda hubung saja."/>
    @endif

    <x-form.input name="level" label="Level" col="mb-3" type="number" required
                  :value="$role->level ?? 100" min="1" max="255"
                  hint="Makin kecil makin tinggi kedudukannya (1 = Super Admin)."/>

    <x-form.input name="description" label="Deskripsi" col="mb-3"
                  :value="$role->description" placeholder="Tanggung jawab role ini secara singkat"/>

    @if ($isEdit && $role->is_system)
        <div class="alert alert-info small py-2 mb-0">
            <i class="bi bi-info-circle"></i>
            Role sistem — tidak dapat dihapus dan kodenya dikunci oleh aplikasi.
        </div>
    @elseif ($isEdit)
        <div class="alert alert-light border small py-2 mb-0">
            <i class="bi bi-person-badge"></i>
            Dipakai {{ $role->users()->count() }} akun pengguna.
        </div>
    @endif
</x-admin.card>
