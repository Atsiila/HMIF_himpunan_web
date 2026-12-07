@extends('layouts.admin')

@section('title', 'Ubah Periode')
@section('page_title', 'Periode')

@section('content')
    <x-admin.header :title="'Ubah ' . $period->name" :subtitle="'Kode ' . $period->code . ' · status saat ini ' . $period->status"
        back="{{ route('admin.periods.show', $period) }}"/>

    @include('admin.periods._form', ['period' => $period])

    @permission('management.manage')
        <div class="mt-4">
            <x-admin.card title="Zona berbahaya" actions="Hanya periode draft yang dapat dihapus">
                @if ($period->status === 'draft')
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-delete-url="{{ route('admin.periods.destroy', $period) }}"
                            data-delete-name="periode {{ $period->name }}">
                        <i class="bi bi-trash"></i> Hapus periode draft
                    </button>
                @else
                    <p class="small text-secondary mb-0">
                        Periode berstatus <x-status-badge :status="$period->status"/> tidak dapat dihapus.
                        Data periode aktif maupun arsip wajib dipertahankan sebagai riwayat organisasi.
                    </p>
                @endif
            </x-admin.card>
        </div>
    @endpermission
@endsection
