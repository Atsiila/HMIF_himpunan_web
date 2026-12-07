@extends('layouts.admin')

@section('title', 'Tambah Akun Pengguna')
@section('page_title', 'Sistem')

@section('content')
    <x-admin.header title="Tambah Akun Pengguna"
        subtitle="Buat akun login panel admin dan tentukan role-nya sekaligus."
        :back="route('admin.users.index')"/>

    @include('admin.users._form')
@endsection
