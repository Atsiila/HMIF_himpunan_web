@extends('layouts.admin')

@section('title', 'Tambah Divisi')
@section('page_title', 'Divisi')

@section('content')
    <x-admin.header title="Tambah Divisi" :subtitle="'Akan disimpan pada periode ' . ($period?->name ?? '-')"
        back="{{ route('admin.departments.index') }}"/>

    @include('admin.departments._form', ['department' => $department, 'memberOptions' => $memberOptions])
@endsection
