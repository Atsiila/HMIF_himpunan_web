@extends('layouts.admin')

@section('title', 'Buat Pengumuman')
@section('page_title', 'Pengumuman Internal')

@section('content')
    <x-admin.header title="Buat Pengumuman Internal" subtitle="Isi pesan, tentukan sasaran, lalu simpan — notifikasi langsung dikirim."
        :back="route('admin.announcements.index')" />

    <form method="POST" action="{{ route('admin.announcements.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.announcements._form')

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Simpan &amp; Kirim</button>
            <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
@endsection
