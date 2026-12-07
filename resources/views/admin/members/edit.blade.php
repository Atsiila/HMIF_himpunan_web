@extends('layouts.admin')

@section('title', 'Ubah Anggota')
@section('page_title', 'Anggota')

@section('content')
    <x-admin.header :title="'Ubah ' . $member->full_name" :subtitle="'NIM ' . $member->nim . ' · angkatan ' . $member->batch"
        back="{{ route('admin.members.show', $member) }}"/>

    @include('admin.members._form', ['member' => $member, 'statuses' => $statuses, 'genders' => $genders, 'userOptions' => $userOptions])

    @permission('members.delete')
        <div class="mt-4">
            <x-admin.card title="Zona berbahaya" actions="Penghapusan bersifat arsip (soft delete)">
                <button type="button" class="btn btn-sm btn-outline-danger"
                        data-delete-url="{{ route('admin.members.destroy', $member) }}"
                        data-delete-name="anggota {{ $member->full_name }}">
                    <i class="bi bi-trash"></i> Hapus anggota ini
                </button>
                <p class="small text-secondary mb-0 mt-2">
                    Riwayat jabatan, iuran, dan kegiatan tetap tersimpan. Anggota dengan jabatan aktif pada
                    periode berjalan tidak dapat dihapus.
                </p>
            </x-admin.card>
        </div>
    @endpermission
@endsection
