@extends('layouts.admin')

@section('title', 'Ubah Barang Inventaris')
@section('page_title', 'Inventaris')

@section('content')
    <x-admin.header :title="'Ubah Barang — ' . $item->name" :subtitle="'Kode ' . $item->code" back="{{ route('admin.inventory.items.show', $item) }}" />

    <form method="POST" action="{{ route('admin.inventory.items.update', $item) }}" enctype="multipart/form-data" data-validate>
        @csrf
        @method('PUT')
        <x-admin.card title="Data Barang" bodyClass="p-3 p-lg-4">
            @include('admin.inventory._form', ['item' => $item])

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                <a href="{{ route('admin.inventory.items.show', $item) }}" class="btn btn-sm btn-light">Batal</a>
            </div>
        </x-admin.card>
    </form>
@endsection
