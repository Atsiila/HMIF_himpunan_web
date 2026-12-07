@extends('layouts.admin')

@section('title', 'Ubah Jabatan')
@section('page_title', 'Kepengurusan')

@section('content')
    <x-admin.header :title="'Ubah ' . $position->name" :subtitle="'Kode ' . $position->code . ' · ' . ($tiers[$position->tier] ?? $position->tier)"
        back="{{ route('admin.management.index') }}"/>

    @include('admin.management._position-form', [
        'position' => $position,
        'period' => $period,
        'tiers' => $tiers,
        'departmentOptions' => $departmentOptions,
        'divisionOptions' => $divisionOptions,
        'parentOptions' => $parentOptions,
    ])

    @permission('management.manage')
        <div class="mt-4">
            <x-admin.card title="Zona berbahaya" actions="Jabatan dengan riwayat penugasan tidak dapat dihapus">
                <button type="button" class="btn btn-sm btn-outline-danger"
                        data-delete-url="{{ route('admin.management.positions.destroy', $position) }}"
                        data-delete-name="jabatan {{ $position->name }}">
                    <i class="bi bi-trash"></i> Hapus jabatan
                </button>
            </x-admin.card>
        </div>
    @endpermission
    @include('admin.management._tiers-modal', ['tierRows' => $tierRows])
@endsection
