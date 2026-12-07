@extends('layouts.admin')

@section('title', 'Tambah Tugas')
@section('page_title', 'Tugas (Kanban)')

@section('content')
    <x-admin.header title="Tambah Tugas" back="{{ route('admin.tasks.index') }}" />

    <x-admin.card bodyClass="p-3 p-lg-4">
        <form method="POST" action="{{ route('admin.tasks.store') }}" data-validate>
            @csrf
            @include('admin.tasks._form')
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
                <a href="{{ route('admin.tasks.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </x-admin.card>
@endsection
