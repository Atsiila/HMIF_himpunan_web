@extends('layouts.admin')

@section('title', 'Kelola Role '.($role->name ?? ''))
@section('page_title', 'Sistem')

@section('content')
    <x-admin.header title="Kelola Role"
        :subtitle="'Role ' . ($role->name ?? '') . ' (' . ($role->code ?? '') . ') — identitas dan hak akses disimpan terpisah'"
        :back="route('admin.roles.index')"/>

    @include('admin.roles._form')
@endsection
