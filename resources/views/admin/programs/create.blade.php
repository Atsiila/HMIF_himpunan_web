@extends('layouts.admin')

@section('title', 'Tambah Program Kerja')
@section('page_title', 'Program Kerja')

@section('content')
    <x-admin.header title="Tambah Program Kerja" back="{{ route('admin.programs.index') }}" />

    <x-admin.card bodyClass="p-3 p-lg-4">
        <form method="POST" action="{{ route('admin.programs.store') }}" enctype="multipart/form-data" data-validate>
            @csrf
            @include('admin.programs._form')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
                <a href="{{ route('admin.programs.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </x-admin.card>
@endsection
