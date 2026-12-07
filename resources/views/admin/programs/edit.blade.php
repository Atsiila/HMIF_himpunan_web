@extends('layouts.admin')

@section('title', 'Ubah Program Kerja')
@section('page_title', 'Program Kerja')

@section('content')
    <x-admin.header title="Ubah Program Kerja" :subtitle="$program->name" back="{{ route('admin.programs.show', $program) }}" />

    <x-admin.card bodyClass="p-3 p-lg-4">
        <form method="POST" action="{{ route('admin.programs.update', $program) }}" enctype="multipart/form-data" data-validate>
            @csrf
            @method('PUT')
            @include('admin.programs._form')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan Perubahan</button>
                <a href="{{ route('admin.programs.show', $program) }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </x-admin.card>
@endsection
