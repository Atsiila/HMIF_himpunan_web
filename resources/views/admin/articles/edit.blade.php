@extends('layouts.admin')

@section('title', 'Ubah Konten')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Ubah Konten" :subtitle="$article->title" :back="route('admin.articles.index')" />

    <form method="POST" action="{{ route('admin.articles.update', $article) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('admin.articles._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            <a href="{{ route('admin.articles.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="button" class="btn btn-outline-danger ms-auto"
                data-delete-url="{{ route('admin.articles.destroy', $article) }}" data-delete-name="konten ini">
                <i class="bi bi-trash me-1"></i>Hapus Konten
            </button>
        </div>

        <p class="small text-secondary mt-3 mb-0">
            Diterbitkan pertama kali: {{ $article->published_at?->format('d F Y H:i') ?? 'belum diterbitkan' }}
            · dibaca {{ number_format($article->views, 0, ',', '.') }} kali.
        </p>
    </form>
@endsection
