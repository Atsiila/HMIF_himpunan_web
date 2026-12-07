@extends('layouts.admin')

@section('title', 'Tambah Kerja Sama')
@section('page_title', 'Konten Website')

@section('content')
    <x-admin.header title="Tambah Kerja Sama" subtitle="Tambahkan mitra atau kolaborasi baru untuk ditampilkan di website publik."
        :back="route('admin.partnerships.index')" />

    <form method="POST" action="{{ route('admin.partnerships.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.partnerships._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Kerja Sama</button>
            <a href="{{ route('admin.partnerships.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
@endsection
