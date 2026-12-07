@extends('layouts.admin')

@section('title', 'Jadwalkan Rapat')
@section('page_title', 'Rapat')

@section('content')
    <x-admin.header title="Jadwalkan Rapat" subtitle="Tentukan agenda, waktu, dan daftar undangan" back="{{ route('admin.meetings.index') }}" />

    <form method="POST" action="{{ route('admin.meetings.store') }}" data-validate>
        @csrf
        <x-admin.card title="Data Rapat" bodyClass="p-3 p-lg-4">
            @include('admin.meetings._form', ['meeting' => null, 'mode' => 'create'])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Rapat</button>
                <a href="{{ route('admin.meetings.index') }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
