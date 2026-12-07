@extends('layouts.admin')

@section('title', 'Peminjaman Inventaris')
@section('page_title', 'Inventaris')

@php $badgeKondisi = ['baik' => 'good', 'rusak_ringan' => 'fair', 'rusak_berat' => 'broken', 'hilang' => 'lost']; @endphp

@section('content')
    <x-admin.header title="Peminjaman Barang Inventaris" subtitle="Barang yang dipinjam, jatuh tempo, dan kondisi pengembaliannya">
        @slot('actions')
            <a href="{{ route('admin.inventory.items') }}" class="btn btn-sm btn-light"><i class="bi bi-box-seam me-1"></i>Daftar Barang</a>
            @permission('inventory.manage')
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#catatPeminjaman">
                    <i class="bi bi-plus-lg me-1"></i>Catat Peminjaman
                </button>
            @endpermission
        @endslot
    </x-admin.header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4"><x-admin.stat label="Sedang Dipinjam" :value="$aktif" icon="bi-arrow-left-right" tone="warning" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Melewati Jatuh Tempo" :value="$terlambat" icon="bi-exclamation-triangle" tone="danger" /></div>
        <div class="col-6 col-lg-4"><x-admin.stat label="Dinyatakan Hilang" :value="$hilang" icon="bi-question-octagon" tone="navy" /></div>
    </div>

    <x-admin.card bodyClass="p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <x-form.input name="q" label="Cari" :value="$filters['q'] ?? ''" placeholder="Nama peminjam, barang, atau keperluan" col="mb-0" />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="barang" label="Barang" :options="$itemOptions" :selected="$filters['barang'] ?? ''" placeholder="Semua barang" col="mb-0" data-auto-submit />
            </div>
            <div class="col-6 col-md-3">
                <x-form.select name="status" label="Status" :options="$statusOptions" :selected="$filters['status'] ?? ''" placeholder="Semua status" col="mb-0" data-auto-submit />
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Terapkan</button>
                <a href="{{ route('admin.inventory.loans') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card :title="$loans->total() . ' peminjaman'" bodyClass="p-0">
        @if ($loans->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Peminjam</th>
                            <th>Jumlah</th>
                            <th>Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Kembali</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            <tr>
                                <td class="small">
                                    <a href="{{ route('admin.inventory.items.show', $loan->item) }}" class="text-decoration-none fw-semibold text-dark">{{ $loan->item?->name ?? 'Barang dihapus' }}</a>
                                    <div class="text-muted" style="font-size:.72rem">{{ $loan->item?->code }}</div>
                                </td>
                                <td class="small">
                                    {{ $loan->borrower_name }}
                                    <div class="text-muted" style="font-size:.72rem">{{ $loan->member?->full_name ?? 'Pihak luar' }}</div>
                                </td>
                                <td class="small">{{ $loan->quantity }} {{ $loan->item?->unit ?? '' }}</td>
                                <td class="small text-muted">{{ optional($loan->borrowed_at)->translatedFormat('d M Y') }}</td>
                                <td class="small">
                                    @if ($loan->due_at)
                                        <span class="{{ $loan->is_overdue && $loan->status === 'borrowed' ? 'text-danger fw-semibold' : 'text-muted' }}">
                                            {{ $loan->due_at->translatedFormat('d M Y') }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ optional($loan->returned_at)->translatedFormat('d M Y') ?: '—' }}</td>
                                <td>
                                    @php
                                        // Komponen badge hanya punya tone primary/success/warning/danger/info,
                                        // jadi 'overdue' dipetakan ke tone 'lost' dengan label sendiri.
                                        $terlambat = $loan->status === 'overdue' || ($loan->is_overdue && $loan->status === 'borrowed');
                                        $tampil = $terlambat ? 'lost' : $loan->status;
                                    @endphp
                                    <x-status-badge :status="$tampil" :label="$terlambat ? 'Terlambat' : null" />
                                    @if ($loan->condition_note)
                                        <div class="text-muted mt-1" style="font-size:.7rem">{{ Str::limit($loan->condition_note, 26) }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($loan->status === 'borrowed' || $loan->status === 'overdue')
                                        @permission('inventory.manage')
                                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#kembali{{ $loan->id }}">
                                                <i class="bi bi-box-arrow-in-down"></i>
                                            </button>
                                        @endpermission
                                    @else
                                        <a href="{{ route('admin.inventory.items.show', $loan->item) }}" class="btn btn-sm btn-light" title="Riwayat barang"><i class="bi bi-clock-history"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $loans->links() }}</div>
        @else
            <x-admin.empty icon="bi-arrow-left-right" title="Belum ada peminjaman" text="Catat peminjaman pertama atau ubah filter status." />
        @endif
    </x-admin.card>

    @permission('inventory.manage')
        @foreach ($loans->whereIn('status', ['borrowed', 'overdue']) as $loan)
            <div class="modal fade" id="kembali{{ $loan->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" action="{{ route('admin.inventory.loans.return', $loan) }}" class="modal-content">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header">
                            <h5 class="modal-title">Pengembalian — {{ $loan->item?->name }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted">
                                Dipinjam oleh <strong>{{ $loan->borrower_name }}</strong> sebanyak {{ $loan->quantity }} {{ $loan->item?->unit }}.
                                Stok akan otomatis dikembalikan ke gudang, kecuali kondisi dipilih <em>hilang</em>.
                            </p>
                            <x-form.input name="returned_at" label="Tanggal Kembali" type="date" :value="now()->toDateString()" required />
                            <x-form.select name="condition" label="Kondisi Saat Dikembalikan"
                                :options="['baik' => 'Baik', 'rusak_ringan' => 'Rusak Ringan', 'rusak_berat' => 'Rusak Berat', 'hilang' => 'Hilang']"
                                selected="baik" placeholder="false" />
                            <x-form.textarea name="condition_note" label="Catatan Kondisi" :rows="3" placeholder="mis. lensa proyekter tergores" />
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                            <button class="btn btn-sm btn-success"><i class="bi bi-check2 me-1"></i>Catat Pengembalian</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach

        <div class="modal fade" id="catatPeminjaman" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <form method="POST" action="{{ route('admin.inventory.loans.store') }}" class="modal-content" data-validate>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Catat Peminjaman Barang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <x-form.select name="inventory_item_id" label="Barang" :options="$itemOptions" required placeholder="Pilih barang" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-form.select name="member_id" label="Anggota Peminjam" :options="$memberOptions" placeholder="Pihak luar / bukan anggota" />
                            </div>
                            <div class="col-12 col-md-6">
                                <x-form.input name="borrower_name" label="Nama Peminjam" required placeholder="mis. Divisi Acara Contoh" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-form.input name="quantity" label="Jumlah" type="number" min="1" value="1" inputmode="numeric" required col="mb-0" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-form.input name="borrowed_at" label="Tanggal Pinjam" type="date" :value="now()->toDateString()" required col="mb-0" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-form.input name="due_at" label="Rencana Kembali" type="date" col="mb-0" />
                            </div>
                            <div class="col-6 col-md-3 d-flex align-items-end">
                                <x-form.input name="purpose" label="Keperluan" placeholder="mis. rapat koordinasi" col="mb-0" />
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                        <button class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i>Simpan Peminjaman</button>
                    </div>
                </form>
            </div>
        </div>
    @endpermission
@endsection
