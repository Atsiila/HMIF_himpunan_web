@extends('layouts.admin')

@section('title', 'Tambah Jabatan')
@section('page_title', 'Kepengurusan')

@section('content')
    <x-admin.header title="Tambah Jabatan" :subtitle="'Periode aktif: ' . ($period?->name ?? '-')"
        back="{{ route('admin.management.index') }}"/>

    @include('admin.management._position-form', [
        'position' => $position,
        'period' => $period,
        'tiers' => $tiers,
        'departmentOptions' => $departmentOptions,
        'divisionOptions' => $divisionOptions,
        'parentOptions' => $parentOptions,
    ])

    @include('admin.management._tiers-modal', ['tierRows' => $tierRows])
@endsection
