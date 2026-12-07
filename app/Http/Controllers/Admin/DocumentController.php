<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Document;
use App\Models\ManagementPeriod;
use App\Services\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Arsip digital dokumen organisasi.
 *
 * Berkas disimpan di disk 'local' (storage/app/private) sehingga tidak pernah
 * dapat diakses lewat URL publik; satu-satunya jalan keluar adalah metode
 * download() di bawah, yang tetap dijaga middleware permission rute.
 */
class DocumentController extends Controller
{
    private const DISK = 'local';

    private const FOLDER = 'dokumen';

    /** Kategori arus; kolom `documents.category` berupa varchar bebas. */
    private const KATEGORI = ['umum', 'panduan', 'formulir', 'laporan', 'notula', 'peraturan', 'surat'];

    public function index(Request $request)
    {
        $query = Document::query()->with(['department', 'period', 'uploader']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where('name', 'like', "%$search%");
        }

        if ($kategori = $request->query('kategori')) {
            $query->where('category', $kategori);
        }

        if ($departemen = $request->query('departemen')) {
            $query->where('department_id', $departemen);
        }

        if ($periode = $request->query('periode')) {
            $query->where('management_period_id', $periode);
        }

        if ($request->query('publik') !== null && $request->query('publik') !== '') {
            $query->where('is_public', $request->boolean('publik'));
        }

        $documents = $query->latest()->paginate(15)->withQueryString();

        return view('admin.documents.index', [
            'documents' => $documents,
            'kategoriOptions' => $this->kategoriOptions(),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->all(),
            'periodOptions' => ManagementPeriod::query()->orderByDesc('year_start')->pluck('name', 'id')->all(),
            'filters' => $request->only(['q', 'kategori', 'departemen', 'periode', 'publik']),
            'totalDokumen' => Document::count(),
            'totalPublik' => Document::where('is_public', true)->count(),
            'totalInternal' => Document::where('is_public', false)->count(),
            'ukuranTotal' => (int) Document::sum('size'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'management_period_id' => ['nullable', 'integer', Rule::exists('management_periods', 'id')],
            'is_public' => ['nullable', 'boolean'],
            'file' => ['required', ...FileStorage::validationRules('document')],
        ], [
            'is_public.boolean' => 'Penanda publik hanya boleh ya/tidak.',
        ]);

        $file = $request->file('file');

        $document = Document::create([
            'name' => $data['name'],
            'category' => $data['category'],
            'department_id' => $data['department_id'] ?? null,
            'management_period_id' => $data['management_period_id'] ?? ManagementPeriod::current()?->getKey(),
            'is_public' => $request->boolean('is_public'),
            'file_path' => FileStorage::store($file, self::FOLDER, 'document', self::DISK),
            'mime_type' => $file->getClientMimeType(),
            'size' => (int) $file->getSize(),
            'uploaded_by' => $request->user()->getKey(),
        ]);

        audit('create', 'Mengunggah dokumen ' . $document->name, $document);

        return back()->with('success', 'Dokumen berhasil diarsipkan.');
    }

    /**
     * Dokumen internal hanya boleh dibuka pemegang huruf letters.manage atau
     * unggahan sendiri; dokumen berflag publik terbuka bagi pemegang letters.view
     * (middleware rute) karena memang boleh tampil di website.
     */
    public function download(Request $request, Document $document)
    {
        $user = $request->user();

        $boleh = $document->is_public
            || $user->hasPermission('letters.manage')
            || (int) $document->uploaded_by === (int) $user->getKey()
            || $user->isSuperAdmin();

        abort_unless($boleh, 403, 'Dokumen ini bersifat internal untuk organisasi.');

        abort_unless($document->file_path && Storage::disk(self::DISK)->exists($document->file_path), 404, 'Berkas dokumen tidak ditemukan di penyimpanan.');

        return Storage::disk(self::DISK)->download($document->file_path, $this->downloadName($document));
    }

    public function destroy(Document $document)
    {
        $name = $document->name;

        FileStorage::delete($document->file_path, self::DISK);
        $document->delete();

        audit('delete', 'Menghapus dokumen ' . $name, $document);

        return back()->with('success', 'Dokumen dan berkasnya telah dihapus.');
    }

    private function kategoriOptions(): array
    {
        $terpakai = Document::query()->distinct()->pluck('category')->filter()->all();
        $semua = array_values(array_unique(array_merge(self::KATEGORI, $terpakai)));

        return array_combine($semua, array_map(fn (string $kategori) => ucfirst($kategori), $semua));
    }

    private function downloadName(Document $document): string
    {
        $extension = pathinfo((string) $document->file_path, PATHINFO_EXTENSION);
        $slug = Str::slug($document->name);

        return $slug . (($extension && ! str_ends_with($slug, '.' . $extension)) ? '.' . $extension : '');
    }
}
