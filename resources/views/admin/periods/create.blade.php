@extends('layouts.admin')

@section('title', 'Buat Periode')
@section('page_title', 'Periode')

@section('content')
    <x-admin.header title="Buat Periode Kepengurusan" subtitle="Periode baru disimpan sebagai draft kecuali dipilih aktif."
        back="{{ route('admin.periods.index') }}"/>

    @include('admin.periods._form', ['period' => $period])
@endsection
