@extends('layouts.admin')

@section('title', 'Tambah Role')
@section('page_title', 'Sistem')

@section('content')
    <x-admin.header title="Tambah Role"
        subtitle="Buat role baru beserta pilihan hak aksesnya. Role buatan pengguna tidak pernah dianggap role sistem."
        :back="route('admin.roles.index')"/>

    @include('admin.roles._form')
@endsection
