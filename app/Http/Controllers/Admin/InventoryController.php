<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\Member;
use App\Services\FileStorage;
use App\Services\NotificationService;
use App\Support\StatusLabel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Inventaris barang & peminjaman.
 *
 * Konvensi stok: kolom `inventory_items.quantity` adalah stok yang tersedia di
 * gudang. Saat peminjaman dibuat stok berkurang, saat pengembalian stok
 * dikembalikan (kecuali barang dinyatakan hilang).
 */
class InventoryController extends Controller
{
    private const KONDISI = ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'];

    private const LOAN_STATUS = ['borrowed', 'returned', 'overdue', 'lost'];

    private const BOBOT_KONDISI = ['baik' => 0, 'rusak_ringan' => 1, 'rusak_berat' => 2, 'hilang' => 3];

    public function __construct(private readonly NotificationService $notifications) {}

    public function items(Request $request)
    {
        $query = InventoryItem::query()->with('department');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%$search%")
                    ->orWhere('name', 'like', "%$search%")
                    ->orWhere('location', 'like', "%$search%");
            });
        }

        foreach ([['kategori', 'category'], ['kondisi', 'condition'], ['departemen', 'department_id']] as [$key, $column]) {
            if ($value = $request->query($key)) {
                $query->where($column, $value);
            }
        }

        if ($request->query('tersedia') === '1') {
            $query->where('quantity', '>', 0);
        }

        $terpinjam = InventoryLoan::query()->whereIn('status', ['borrowed', 'overdue'])->sum('quantity');

        return view('admin.inventory.items', [
            'items' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'kategoriOptions' => $this->kategoriOptions(),
            'kondisiOptions' => array_combine(self::KONDISI, array_map([StatusLabel::class, 'text'], self::KONDISI)),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'filters' => $request->only(['q', 'kategori', 'kondisi', 'departemen', 'tersedia']),
            'totalBarang' => InventoryItem::count(),
            'totalUnit' => (int) InventoryItem::sum('quantity'),
            'unitTerpinjam' => (int) $terpinjam,
            'rusak' => InventoryItem::whereIn('condition', ['rusak_ringan', 'rusak_berat'])->count(),
        ]);
    }

    public function createItem()
    {
        return view('admin.inventory.create', $this->formData());
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate($this->itemRules());

        if ($request->hasFile('image')) {
            $data['image'] = FileStorage::store($request->file('image'), 'inventaris', 'image', 'public');
        }

        $item = InventoryItem::create($data);
        audit('create', 'Menambah barang inventaris ' . $item->code . ' — ' . $item->name, $item);

        return redirect()->route('admin.inventory.items.show', $item)->with('success', 'Barang inventaris ditambahkan.');
    }

    public function showItem(InventoryItem $item)
    {
        $item->load('department');

        $riwayat = $item->loans()->with(['member', 'handler'])->latest('borrowed_at')->limit(30)->get();

        return view('admin.inventory.show', [
            'item' => $item,
            'riwayat' => $riwayat,
            'memberOptions' => Member::query()->where('status', 'aktif')->orderBy('full_name')->pluck('full_name', 'id')->all(),
            'kondisiOptions' => array_combine(self::KONDISI, array_map([StatusLabel::class, 'text'], self::KONDISI)),
            'sedangDipinjam' => $item->loans()->whereIn('status', ['borrowed', 'overdue'])->get(),
            'terlambat' => $item->loans()->where('status', 'borrowed')->whereDate('due_at', '<', now()->toDateString())->count(),
            'totalPeminjaman' => $item->loans()->count(),
            'keperluan' => $item->loans()->whereNotNull('purpose')->select('purpose', DB::raw('count(*) as total'))
                ->groupBy('purpose')->orderByDesc('total')->limit(5)->get(),
        ]);
    }

    public function editItem(InventoryItem $item)
    {
        return view('admin.inventory.edit', $this->formData() + ['item' => $item]);
    }

    public function updateItem(Request $request, InventoryItem $item)
    {
        $rules = $this->itemRules($item);

        // Stok tidak boleh diturunkan di bawah jumlah yang sedang dipinjam.
        $dipinjam = (int) $item->loans()->whereIn('status', ['borrowed', 'overdue'])->sum('quantity');
        $rules['quantity'][] = 'min:' . $dipinjam;

        $data = $request->validate($rules, [
            'quantity.min' => 'Stok tidak boleh lebih kecil dari ' . $dipinjam . ' unit yang sedang dipinjam.',
        ]);

        if ($request->hasFile('image')) {
            FileStorage::delete($item->image);
            $data['image'] = FileStorage::store($request->file('image'), 'inventaris', 'image', 'public');
        }

        $item->update($data);
        audit('update', 'Memperbarui barang inventaris ' . $item->code, $item);

        return redirect()->route('admin.inventory.items.show', $item)->with('success', 'Data barang diperbarui.');
    }

    public function destroyItem(InventoryItem $item)
    {
        $aktif = $item->loans()->whereIn('status', ['borrowed', 'overdue'])->count();

        if ($aktif > 0) {
            return back()->with('error', "Barang {$item->name} masih tercatat dipinjam ($aktif peminjaman aktif) dan tidak dapat dihapus.");
        }

        $nama = $item->name;
        FileStorage::delete($item->image);
        $item->delete();

        audit('delete', 'Menghapus barang inventaris ' . $nama, $item);

        return redirect()->route('admin.inventory.items')->with('success', 'Barang dihapus dari daftar inventaris.');
    }

    // ------------------------------------------------------------------ peminjaman

    public function loans(Request $request)
    {
        $query = InventoryLoan::query()->with(['item', 'member', 'handler']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('borrower_name', 'like', "%$search%")
                    ->orWhere('purpose', 'like', "%$search%")
                    ->orWhereHas('item', function ($iq) use ($search) {
                        $iq->where('name', 'like', "%$search%")->orWhere('code', 'like', "%$search%");
                    });
            });
        }

        if ($barang = $request->query('barang')) {
            $query->where('inventory_item_id', $barang);
        }

        $status = $request->query('status');

        if ($status === 'overdue') {
            $query->where('status', 'borrowed')->whereNotNull('due_at')->whereDate('due_at', '<', now()->toDateString());
        } elseif ($status && in_array($status, self::LOAN_STATUS, true)) {
            $query->where('status', $status);
        }

        return view('admin.inventory.loans', [
            'loans' => $query->orderByRaw("FIELD(status, 'borrowed', 'overdue') DESC")->latest('borrowed_at')->paginate(15)->withQueryString(),
            'itemOptions' => InventoryItem::query()->orderBy('name')->pluck('name', 'id')->all(),
            'memberOptions' => Member::query()->where('status', 'aktif')->orderBy('full_name')->pluck('full_name', 'id')->all(),
            'statusOptions' => array_combine(self::LOAN_STATUS, array_map([StatusLabel::class, 'text'], self::LOAN_STATUS)),
            'filters' => $request->only(['q', 'status', 'barang']),
            'aktif' => InventoryLoan::whereIn('status', ['borrowed'])->count(),
            'terlambat' => InventoryLoan::where('status', 'borrowed')->whereNotNull('due_at')->whereDate('due_at', '<', now()->toDateString())->count(),
            'hilang' => InventoryLoan::where('status', 'lost')->count(),
        ]);
    }

    public function storeLoan(Request $request)
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')],
            'member_id' => ['nullable', 'integer', Rule::exists('members', 'id')],
            'borrower_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'borrowed_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:borrowed_at'],
            'purpose' => ['nullable', 'string', 'max:255'],
        ], [
            'borrower_name.required' => 'Nama peminjam wajib diisi (anggota atau pihak luar).',
        ]);

        $tersedia = 0;

        $loan = DB::transaction(function () use ($request, $data, &$tersedia) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($data['inventory_item_id']);
            $tersedia = (int) $item->quantity;

            if ((int) $data['quantity'] > $tersedia) {
                return null;
            }

            $loan = InventoryLoan::create($data + [
                'status' => 'borrowed',
                'handled_by' => $request->user()->getKey(),
            ]);

            $item->decrement('quantity', (int) $data['quantity']);

            return $loan;
        });

        if (! $loan) {
            return back()->withInput()->with('error', "Stok {$data['quantity']} unit melebihi sisa tersedia ($tersedia unit).");
        }

        $loan->load('item');
        audit('create', 'Mencatat peminjaman ' . $loan->item->name . ' oleh ' . $loan->borrower_name, $loan);

        if ($loan->member?->user) {
            $this->notifications->push(
                collect([$loan->member->user]),
                'Peminjaman barang tercatat',
                $loan->item->name . ' sebanyak ' . $loan->quantity . ' unit' . ($loan->due_at ? ', jatuh tempo ' . $loan->due_at->format('d/m/Y') : ''),
                route('admin.inventory.items.show', $loan->item),
                'bi-box-seam',
                'info',
            );
        }

        return redirect()->route('admin.inventory.loans')->with('success', 'Peminjaman tercatat dan stok gudang dikurangi.');
    }

    /**
     * Pengembalian: stok dikembalikan ke gudang, kondisi saat kembali dicatat,
     * dan barang yang hilang tidak dikembalikan ke stok.
     */
    public function returnLoan(Request $request, InventoryLoan $loan)
    {
        if ($loan->status === 'returned') {
            return back()->with('error', 'Peminjaman ini sudah berstatus dikembalikan.');
        }

        $data = $request->validate([
            'returned_at' => ['required', 'date'],
            'condition' => ['required', Rule::in(self::KONDISI)],
            'condition_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'condition.required' => 'Pilih kondisi barang saat dikembalikan.',
        ]);

        $hilang = $data['condition'] === 'hilang';

        DB::transaction(function () use ($request, $loan, $data, $hilang) {
            $loan->update([
                'returned_at' => Carbon::parse($data['returned_at']),
                'status' => $hilang ? 'lost' : 'returned',
                'condition_note' => $data['condition_note'] ? $data['condition'] . ' — ' . $data['condition_note'] : $data['condition'],
                'handled_by' => $request->user()->getKey(),
            ]);

            $item = InventoryItem::query()->lockForUpdate()->findOrFail($loan->inventory_item_id);

            if (! $hilang) {
                $item->increment('quantity', (int) $loan->quantity);
            }

            // Kondisi barang mengikuti kerusakan terburuk yang pernah tercatat.
            $bobotBaru = self::BOBOT_KONDISI[$data['condition']] ?? 0;
            $bobotSekarang = self::BOBOT_KONDISI[$item->condition] ?? 0;

            if ($bobotBaru > $bobotSekarang && $item->condition !== 'hilang') {
                $item->update(['condition' => $data['condition']]);
            }
        });

        $loan->load('item');
        audit('update', 'Mencatat pengembalian ' . $loan->item->name . ' (' . $loan->borrower_name . ')', $loan);

        return back()->with('success', $hilang
            ? 'Peminjaman ditutup dengan status hilang; stok tidak dikembalikan.'
            : 'Barang dikembalikan dan stok gudang telah ditambah kembali.');
    }

    // ------------------------------------------------------------------ helpers

    private function formData(): array
    {
        return [
            'kategoriOptions' => $this->kategoriOptions(),
            'kondisiOptions' => array_combine(self::KONDISI, array_map([StatusLabel::class, 'text'], self::KONDISI)),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'memberOptions' => Member::query()->where('status', 'aktif')->orderBy('full_name')->pluck('full_name', 'id')->all(),
            'itemOptions' => InventoryItem::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    private function itemRules(?InventoryItem $item = null): array
    {
        return [
            'code' => [
                'required', 'string', 'max:40',
                Rule::unique('inventory_items', 'code')->ignore($item?->getKey())->withoutTrashed(),
            ],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'condition' => ['required', Rule::in(self::KONDISI)],
            'location' => ['nullable', 'string', 'max:255'],
            'acquired_at' => ['nullable', 'date'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'image' => ['nullable', ...FileStorage::validationRules('image')],
        ];
    }

    private function kategoriOptions(): array
    {
        $terpakai = InventoryItem::query()->distinct()->pluck('category')->filter()->all();
        $dasar = ['umum', 'elektronik', 'perlengkapan', 'dokumentasi', 'mebel', 'kendaraan'];
        $semua = array_values(array_unique(array_merge($dasar, $terpakai)));

        return array_combine($semua, array_map(fn (string $kategori) => ucfirst($kategori), $semua));
    }
}
