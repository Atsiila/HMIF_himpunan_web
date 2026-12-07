@extends('layouts.admin')

@section('title', 'Detail Barang ' . $item->name)
@section('page_title', 'Inventaris')

@php $badgeKondisi = ['baik' => 'good', 'rusak_ringan' => 'fair', 'rusak_berat' => 'broken', 'hilang' => 'lost']; @endphp

@section('content')
    <x-admin.header :title="$item->name" :subtitle="'Kode ' . $item->code . ' · stok tersedia ' . $item->quantity . ' ' . $item->unit" back="{{ route('admin.inventory.items') }}">
        @slot('actions')
            @permission('inventory.manage')
                <a href="{{ route('admin.inventory.items.edit', $item) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil me-1"></i>Ubah</a>
                <button class="btn btn-sm btn-light text-danger" data-delete-url="{{ route('admin.inventory.items.destroy', $item) }}" data-delete-name="barang {{ $item->name }}">
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-admin.stat label="Stok Tersedia" :value="$item->quantity . ' ' . $item->unit" icon="bi-box-seam" tone="primary" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Sedang Dipinjam" :value="$item->borrowed_quantity" icon="bi-arrow-left-right" tone="warning" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Total Peminjaman" :value="$totalPeminjaman" icon="bi-clock-history" tone="info" /></div>
        <div class="col-6 col-lg-3"><x-admin.stat label="Melewati Jatuh Tempo" :value="$terlambat" icon="bi-exclamation-triangle" tone="danger" /></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <x-admin.card title="Data Barang" bodyClass="p-3 p-lg-4">
                <div class="d-flex gap-3 mb-3">
                    @if ($item->image)
                        <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->name }}" class="rounded border" width="120" height="120" style="object-fit:cover">
                    @else
                        <img src="{{ asset('images/content-placeholder.svg') }}" alt="" class="rounded border" width="120" height="120" style="object-fit:cover">
                    @endif
                    <div>
                        <div class="mb-2">
                            <x-status-badge :status="$badgeKondisi[$item->condition] ?? 'fair'" :label="ucfirst(str_replace('_', ' ', $item->condition))" />
                            <span class="badge badge-soft-info">{{ ucfirst($item->category) }}</span>
                        </div>
                        <dl class="row small mb-0">
                            <dt class="col-sm-5">Lokasi</dt><dd class="col-sm-7">{{ $item->location ?: '—' }}</dd>
                            <dt class="col-sm-5">Departemen</dt><dd class="col-sm-7">{{ $item->department?->name ?? '—' }}</dd>
                            <dt class="col-sm-5">Satuan</dt><dd class="col-sm-7">{{ $item->unit }}</dd>
                            <dt class="col-sm-5">Tanggal perolehan</dt><dd class="col-sm-7">{{ optional($item->acquired_at)->translatedFormat('d F Y') ?: '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Riwayat Peminjaman &amp; Penggunaan" bodyClass="p-0">
                @if ($riwayat->count())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Peminjam</th>
                                    <th>Jumlah</th>
                                    <th>Pinjam / Kembali</th>
                                    <th>Keperluan</th>
                                    <th>Status</th>
                                    <th>Kondisi saat kembali</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($riwayat as $loan)
                                    <tr>
                                        <td class="small">
                                            <span class="fw-semibold">{{ $loan->borrower_name }}</span>
                                            @if ($loan->member)
                                                <div class="text-muted" style="font-size:.72rem">{{ $loan->member->full_name }}</div>
                                            @endif
                                        </td>
                                        <td class="small">{{ $loan->quantity }} {{ $item->unit }}</td>
                                        <td class="small text-muted">
                                            {{ optional($loan->borrowed_at)->translatedFormat('d M Y') }}
                                            <div>s/d {{ optional($loan->returned_at)->translatedFormat('d M Y') ?: ($loan->due_at ? $loan->due_at->translatedFormat('d M Y') : '—') }}</div>
                                        </td>
                                        <td class="small">{{ Str::limit((string) $loan->purpose, 30) ?: '—' }}</td>
                                        <td>
                                            @php
                                                // Komponen badge hanya punya tone primary/success/warning/danger/info,
                                                // jadi 'overdue' dipetakan ke tone 'lost' dengan label sendiri.
                                                $terlambat = $loan->status === 'overdue' || ($loan->is_overdue && $loan->status === 'borrowed');
                                                $tampil = $terlambat ? 'lost' : $loan->status;
                                            @endphp
                                            <x-status-badge :status="$tampil" :label="$terlambat ? 'Terlambat' : null" />
                                        </td>
                                        <td class="small text-muted">{{ Str::limit((string) $loan->condition_note, 32) ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty icon="bi-arrow-left-right" title="Belum pernah dipinjam" text="Riwayat penggunaan akan muncul di sini." />
                @endif
            </x-admin.card>

            @if ($keperluan->count())
                <x-admin.card title="Penggunaan Terbanyak (keperluan)" bodyClass="p-3 p-lg-4">
                    @foreach ($keperluan as $baris)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-1">
                            <span class="small">{{ Str::limit($baris->purpose, 52) }}</span>
                            <span class="badge badge-soft-primary">{{ $baris->total }}×</span>
                        </div>
                    @endforeach
                </x-admin.card>
            @endif
        </div>

        <div class="col-12 col-lg-5">
            @permission('inventory.manage')
                <x-admin.card title="Catat Peminjaman" bodyClass="p-3 p-lg-4">
                    <form method="POST" action="{{ route('admin.inventory.loans.store') }}" data-validate>
                        @csrf
                        <input type="hidden" name="inventory_item_id" value="{{ $item->getKey() }}">
                        <div class="alert alert-light border small py-2 mb-3" role="alert">
                            Stok tersedia saat ini: <strong>{{ $item->quantity }} {{ $item->unit }}</strong>.
                        </div>
                        <x-form.select name="member_id" label="Anggota Peminjam" :options="$memberOptions" placeholder="Pihak luar / bukan anggota" />
                        <x-form.input name="borrower_name" label="Nama Peminjam" required placeholder="mis. Panitia Workshop Contoh" />
                        <div class="row g-2">
                            <div class="col-6">
                                <x-form.input name="quantity" label="Jumlah" type="number" min="1" :max="$item->quantity" inputmode="numeric" value="1" required col="mb-0" />
                            </div>
                            <div class="col-6">
                                <x-form.input name="borrowed_at" label="Tanggal Pinjam" type="date" :value="now()->toDateString()" required col="mb-0" />
                            </div>
                            <div class="col-6 mt-3">
                                <x-form.input name="due_at" label="Rencana Kembali" type="date" col="mb-0" :hint="'Satuan barang: ' . $item->unit . '.'" />
                            </div>
                        </div>
                        <div class="mt-3">
                            <x-form.input name="purpose" label="Keperluan" placeholder="mis. Kegiatan pelatihan bulanan" />
                        </div>
                        <button class="btn btn-primary btn-sm w-100"><i class="bi bi-hand-index-thumb me-1"></i>Catat Peminjaman</button>
                    </form>
                </x-admin.card>
            @endpermission

            <x-admin.card title="Masih Dipinjam" :actions="$sedangDipinjam->count() . ' peminjaman'" bodyClass="p-3 p-lg-4">
                @forelse ($sedangDipinjam as $loan)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="small fw-semibold">{{ $loan->borrower_name }} · {{ $loan->quantity }} {{ $item->unit }}</div>
                            @if ($loan->is_overdue)
                                <span class="badge badge-soft-danger">Terlambat</span>
                            @else
                                <x-status-badge status="borrowed" />
                            @endif
                        </div>
                        <div class="small text-muted mb-2">
                            Dipinjam {{ optional($loan->borrowed_at)->translatedFormat('d M Y') }}
                            · jatuh tempo {{ optional($loan->due_at)->translatedFormat('d M Y') ?: 'belum ditentukan' }}
                        </div>

                        @permission('inventory.manage')
                            <form method="POST" action="{{ route('admin.inventory.loans.return', $loan) }}" class="row g-2 align-items-end">
                                @csrf
                                @method('PATCH')
                                <div class="col-6">
                                    <x-form.input name="returned_at" label="Tanggal Kembali" type="date" :value="now()->toDateString()" required col="mb-0" />
                                </div>
                                <div class="col-6">
                                    <x-form.select name="condition" label="Kondisi Kembali" :options="$kondisiOptions" selected="baik" placeholder="false" col="mb-0" />
                                </div>
                                <div class="col-12">
                                    <x-form.input name="condition_note" label="Catatan Kondisi" placeholder="mis. tas penyimpanan hilang satu" col="mb-0" />
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-success w-100"><i class="bi bi-box-arrow-in-down me-1"></i>Catat Pengembalian</button>
                                </div>
                            </form>
                        @endpermission
                    </div>
                @empty
                    <x-admin.empty icon="bi-check2-all" title="Semua barang ada di gudang" text="Tidak ada peminjaman aktif untuk barang ini." />
                @endforelse
            </x-admin.card>
        </div>
    </div>
@endsection
