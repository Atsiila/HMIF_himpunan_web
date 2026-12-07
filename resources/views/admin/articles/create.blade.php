@extends('layouts.admin')

@section('title', 'Tulis Konten')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Tulis Berita / Artikel" subtitle="Konten ini akan dibaca oleh halaman publik Berita &amp; Artikel."
        :back="route('admin.articles.index')" />

    <form method="POST" action="{{ route('admin.articles.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.articles._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Konten</button>
            <a href="{{ route('admin.articles.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
@endsection
