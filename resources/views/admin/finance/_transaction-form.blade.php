{{-- Form transaksi: dipakai bersama oleh create.blade.php dan edit.blade.php. --}}
<form action="{{ $action }}" method="POST" enctype="multipart/form-data" data-validate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <x-admin.card title="Rincian transaksi">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-form.select name="type" label="Tipe transaksi" :options="['income' => 'Pemasukan', 'expense' => 'Pengeluaran']"
                            :selected="$transaction->type" placeholder="false" required col="mb-0" />
                    </div>
                    <div class="col-md-6">
                        <x-form.select name="finance_category_id" label="Kategori" :options="$categoryOptions"
                            :selected="$transaction->finance_category_id" required col="mb-0"
                            hint="Kategori harus searah dengan tipe (pemasukan/pengeluaran)." />
                    </div>

                    <div class="col-md-4">
                        <x-form.input name="transaction_date" label="Tanggal" type="date"
                            :value="$transaction->transaction_date?->format('Y-m-d') ?? now()->toDateString()" required col="mb-0" />
                    </div>
                    <div class="col-md-4">
                        <x-form.input name="amount" label="Jumlah (Rp)" type="number" inputmode="numeric" min="1" step="1"
                            :value="$transaction->amount ? (float) $transaction->amount : ''" required col="mb-0" />
                    </div>
                    <div class="col-md-4">
                        <x-form.select name="payment_method" label="Metode pembayaran" :options="$methodOptions"
                            :selected="$transaction->payment_method" col="mb-0" hint="Tunai / transfer / QRIS." />
                    </div>

                    <div class="col-12">
                        <x-form.textarea name="description" label="Uraian" :value="$transaction->uraian" rows="3" required
                            hint="Maksimal 200 karakter. Metode pembayaran tercatat sebagai penanda di belakang uraian." />
                    </div>

                    <div class="col-md-4">
                        <x-form.select name="program_id" label="Program kerja terkait" :options="$programOptions"
                            :selected="$transaction->program_id" col="mb-0" />
                    </div>
                    <div class="col-md-4">
                        <x-form.select name="department_id" label="Departemen terkait" :options="$departmentOptions"
                            :selected="$transaction->department_id" col="mb-0" />
                    </div>
                    <div class="col-md-4">
                        <x-form.select name="budget_id" label="Pos anggaran (realisasi)" :options="$budgetOptions"
                            :selected="$transaction->realizations->first()?->budget_id" col="mb-0"
                            hint="Hanya untuk pengeluaran; otomatis tercatat sebagai realisasi anggaran." />
                    </div>

                    <div class="col-12">
                        <x-form.file name="evidence" label="Bukti transaksi" accept=".pdf,.jpg,.jpeg,.png"
                            hint="PDF/JPG/PNG maks 2 MB. Berkas disimpan privat dan hanya bisa dibuka lewat halaman detail." />
                    </div>
                </div>
            </x-admin.card>
        </div>

        <div class="col-lg-4">
            <x-admin.card title="Penyimpanan">
                @if ($transaction->exists)
                    <div class="small mb-3">
                        <div class="text-muted">Kode transaksi</div>
                        <div class="fw-semibold">{{ $transaction->code }}</div>
                        <div class="text-muted mt-2">Status</div>
                        <x-status-badge :status="$transaction->status" />
                        <div class="text-muted mt-2">Periode</div>
                        <div>{{ $period?->name ?? '—' }}</div>
                    </div>
                @else
                    <p class="small text-muted">Kode transaksi dibuat otomatis berpola <code>TRX-YYYYMM-0001</code>
                        dan periode diambil dari periode kepengurusan aktif.</p>
                @endif

                <div class="d-grid gap-2">
                    <button class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i>{{ $transaction->exists ? 'Simpan perubahan' : 'Simpan transaksi' }}
                    </button>
                    <a href="{{ $transaction->exists ? route('admin.finance.transactions.show', $transaction) : route('admin.finance.transactions') }}"
                        class="btn btn-light btn-sm">Batal</a>
                </div>
            </x-admin.card>

            @if ($transaction->exists && $transaction->evidence_path)
                <x-admin.card title="Bukti saat ini">
                    <p class="small text-muted mb-2">Bukti tersimpan di storage privat; unggah berkas baru untuk mengganti.</p>
                    <a class="btn btn-sm btn-light w-100" target="_blank"
                        href="{{ route('admin.finance.transactions.show', ['transaction' => $transaction, 'bukti' => 1]) }}">
                        <i class="bi bi-file-earmark me-1"></i>Lihat bukti
                    </a>
                </x-admin.card>
            @endif
        </div>
    </div>
</form>
