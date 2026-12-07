@extends('layouts.admin')

@section('title', 'Ubah Akun '.($user->name ?? 'Pengguna'))
@section('page_title', 'Sistem')

@section('content')
    <x-admin.header title="Ubah Akun Pengguna"
        :subtitle="'Akun ' . ($user->email ?? '') . ' — ' . ($user->role_label ?? 'tanpa role')"
        :back="route('admin.users.index')"/>

    @include('admin.users._form')
@endsection
