@extends('layouts.admin')

@section('title', 'Ubah Prestasi')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Ubah Prestasi" :subtitle="$achievement->title" :back="route('admin.achievements.index')" />

    <form method="POST" action="{{ route('admin.achievements.update', $achievement) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.achievements._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            <a href="{{ route('admin.achievements.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="button" class="btn btn-outline-danger ms-auto"
                data-delete-url="{{ route('admin.achievements.destroy', $achievement) }}" data-delete-name="prestasi ini">
                <i class="bi bi-trash me-1"></i>Hapus
            </button>
        </div>
    </form>
@endsection
