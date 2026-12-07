@extends('layouts.admin')

@section('title', 'Tambah Anggota')
@section('page_title', 'Anggota')

@section('content')
    <x-admin.header title="Tambah Anggota" subtitle="Lengkapi identitas anggota. Kolom bertanda * wajib diisi."
        back="{{ route('admin.members.index') }}"/>

    @include('admin.members._form', ['member' => $member, 'statuses' => $statuses, 'genders' => $genders, 'userOptions' => $userOptions])
@endsection
