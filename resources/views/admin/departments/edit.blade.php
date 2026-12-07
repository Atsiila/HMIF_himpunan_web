@extends('layouts.admin')

@section('title', 'Ubah Divisi')
@section('page_title', 'Divisi')

@section('content')
    <x-admin.header :title="'Ubah ' . $department->name" :subtitle="'Kode ' . $department->code . ' · periode ' . ($period?->name ?? '-')"
        back="{{ route('admin.departments.show', $department) }}"/>

    @include('admin.departments._form', ['department' => $department, 'memberOptions' => $memberOptions])

    @permission('departments.manage')
        <div class="mt-4">
            <x-admin.card title="Zona berbahaya" actions="Divisi dengan penugasan aktif tidak dapat dihapus">
                <button type="button" class="btn btn-sm btn-outline-danger"
                        data-delete-url="{{ route('admin.departments.destroy', $department) }}"
                        data-delete-name="divisi {{ $department->name }}">
                    <i class="bi bi-trash"></i> Hapus divisi
                </button>
                <p class="small text-secondary mb-0 mt-2">
                    Penghapusan bersifat arsip. Jabatan yang sudah punya riwayat penugasan akan menahan penghapusan
                    supaya jejak kepengurusan tidak hilang.
                </p>
            </x-admin.card>
        </div>
    @endpermission
@endsection
