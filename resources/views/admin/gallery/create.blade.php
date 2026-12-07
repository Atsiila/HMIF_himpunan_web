@extends('layouts.admin')

@section('title', 'Album Baru')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Buat Album Galeri" subtitle="Setelah album dibuat, unggah banyak foto sekaligus pada halaman berikutnya."
        :back="route('admin.gallery.index')" />

    <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.gallery._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Buat Album</button>
            <a href="{{ route('admin.gallery.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
@endsection
