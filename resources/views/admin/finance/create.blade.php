@extends('layouts.admin')

@section('title', 'Catat Transaksi')
@section('page_title', 'Keuangan')

@section('content')
    <x-admin.header title="Catat Transaksi" subtitle="Pemasukan atau pengeluaran baru"
        :back="route('admin.finance.transactions')" />

    @include('admin.finance._transaction-form', [
        'action' => route('admin.finance.transactions.store'),
        'method' => 'POST',
    ])
@endsection
