@extends('layouts.admin')

@section('title', 'Ubah Rapat')
@section('page_title', 'Rapat')

@section('content')
    <x-admin.header :title="'Ubah Rapat — ' . $meeting->title" back="{{ route('admin.meetings.show', $meeting) }}" />

    <form method="POST" action="{{ route('admin.meetings.update', $meeting) }}" data-validate>
        @csrf
        @method('PUT')
        <x-admin.card title="Data Rapat" bodyClass="p-3 p-lg-4">
            @include('admin.meetings._form', ['meeting' => $meeting, 'mode' => 'edit'])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                <a href="{{ route('admin.meetings.show', $meeting) }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
