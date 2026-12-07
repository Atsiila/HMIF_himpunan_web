@extends('layouts.admin')

@section('title', 'Ubah Kerja Sama')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Ubah Kerja Sama" :subtitle="$partnership->name" :back="route('admin.partnerships.index')" />

    <form method="POST" action="{{ route('admin.partnerships.update', $partnership) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.partnerships._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            <a href="{{ route('admin.partnerships.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="button" class="btn btn-outline-danger ms-auto"
                data-delete-url="{{ route('admin.partnerships.destroy', $partnership) }}"
                data-delete-name="kerja sama {{ $partnership->name }}">
                <i class="bi bi-trash me-1"></i>Hapus
            </button>
        </div>
    </form>
@endsection
