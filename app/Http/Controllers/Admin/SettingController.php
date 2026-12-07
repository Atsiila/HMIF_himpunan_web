<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManagementPeriod;
use App\Models\Setting;
use App\Services\FileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Pengaturan website: seluruh baris tabel `settings` dirender sesuai kolom
 * group + type-nya (text / textarea / select / boolean / color / image) sehingga
 * input selalu cocok tanpa perlu hardcode daftar key.
 *
 * Nilai disimpan lewat Setting::set() yang otomatis flush cache 'settings.all'.
 */
class SettingController extends Controller
{
    /** Urutan + judul section pada layar pengaturan. */
    private const GROUP_LABELS = [
        'general' => 'Umum',
        'contact' => 'Kontak',
        'theme' => 'Tema',
        'profile' => 'Profil Organisasi',
        'homepage' => 'Halaman Depan & Publikasi',
        'footer' => 'Footer',
    ];

    /** Berkas gambar ditangani rute terpisah (admin.settings.logo). */
    private const IMAGE_KEYS = ['site_logo', 'site_favicon'];

    public function index(Request $request)
    {
        $settings = Setting::query()->orderBy('group')->orderBy('sort_order')->get();

        $grouped = $settings->groupBy('group');

        return view('admin.settings.index', [
            'grouped' => $grouped,
            'groupLabels' => self::GROUP_LABELS,
            'activePeriod' => ManagementPeriod::current(),
            'periodOptions' => ManagementPeriod::query()->orderByDesc('year_start')->pluck('name', 'id')->all(),
            'imageSettings' => $settings->whereIn('key', self::IMAGE_KEYS)->keyBy('key'),
        ]);
    }

    public function update(Request $request)
    {
        $rows = Setting::query()->get()->keyBy('key');

        $rules = [];
        $attributes = [];

        foreach ($rows as $key => $row) {
            if (in_array($key, self::IMAGE_KEYS, true)) {
                continue; // diganti lewat uploadLogo()
            }

            $rules['settings.' . $key] = $this->rulesForRow($row);
            $attributes['settings.' . $key] = $row->label;
        }

        $rules['active_management_period_id'] = ['nullable', 'integer'];

        $data = $request->validate($rules, [
            'settings.*.regex' => 'Format warna harus #rrggbb.',
            'settings.*.in' => 'Nilai ":attribute" harus salah satu pilihan yang tersedia.',
            'active_management_period_id.integer' => 'Periode kepengurusan tidak valid.',
        ], $attributes);

        $changed = 0;
        $submitted = $data['settings'] ?? [];

        foreach ($rows as $key => $row) {
            if (in_array($key, self::IMAGE_KEYS, true)) {
                continue;
            }

            // Hanya key yang benar-benar ada pada form ini yang dituliskan. Tanpa penjagaan ini,
            // form "Periode Kepengurusan Aktif" (yang hanya mengirim satu field) akan men-null-kan
            // seluruh setting lain karena kotak tak-tercentang memang hilang dari request.
            if (! array_key_exists($key, $submitted)) {
                continue;
            }

            $value = $submitted[$key];

            if ($row->type === 'boolean') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            } else {
                $value = is_string($value) ? trim($value) : $value;
                $value = ($value === '') ? null : $value;
            }

            if ((string) $row->value !== (string) ($value ?? '')) {
                Setting::set($key, $value);
                $changed++;
            }
        }

        Setting::flush();

        if ($periodId = $data['active_management_period_id'] ?? null) {
            $this->activatePeriod($request, (int) $periodId);
        }

        audit('update', 'Memperbarui ' . max(1, $changed) . ' pengaturan website');

        return back()->with('success', 'Pengaturan disimpan (' . $changed . ' perubahan).');
    }

    /** Unggah logo & favicon pada disk public; berkas lama dihapus. */
    public function uploadLogo(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(self::IMAGE_KEYS)],
            'file' => ['required', ...FileStorage::validationRules('logo')],
        ], [
            'key.required' => 'Parameter key (site_logo / site_favicon) wajib dikirim.',
            'key.in' => 'Key gambar hanya boleh site_logo atau site_favicon.',
            'file.mimes' => 'Logo harus berformat PNG, SVG, WEBP, atau JPG.',
            'file.max' => 'Logo maksimal 1 MB.',
        ]);

        $key = $data['key'];
        $setting = Setting::query()->firstOrNew(['key' => $key]);
        $lama = $setting->value ?: Setting::get($key);

        $path = FileStorage::store($request->file('file'), 'logo', 'logo', 'public');

        Setting::set($key, $path);

        if ($lama) {
            FileStorage::delete($lama, 'public');
        }

        audit('update', 'Mengunggah ulang ' . ($key === 'site_favicon' ? 'favicon' : 'logo') . ' organisasi');

        return back()->with('success', ($key === 'site_favicon' ? 'Favicon' : 'Logo') . ' berhasil diperbarui.');
    }

    // ---------------------------------------------------------------- Helper privat

    /** @return array<int, string> */
    private function rulesForRow(Setting $row): array
    {
        if ($row->type === 'select') {
            $values = $this->optionValues($row);

            return $values
                ? ['nullable', 'string', 'in:' . implode(',', $values)]
                : ['nullable', 'string', 'max:255'];
        }

        return match ($row->type) {
            'textarea' => ['nullable', 'string', 'max:10000'],
            'boolean' => ['nullable', 'boolean'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'image' => ['nullable', 'string', 'max:255'],
            default => ['nullable', 'string', 'max:2000'],
        };
    }

    /** Opsi select bisa berupa list ["a","b"] maupun map {"a":"Label"}. */
    private function optionValues(Setting $row): array
    {
        $options = $row->options ?? [];

        $values = array_is_list($options) ? $options : array_keys($options);

        return array_map(fn ($v) => (string) $v, $values);
    }

    /**
     * Mengganti periode kepengurusan aktif. Sesuai kontrak modul periode, ini hanya
     * mengubah kolom status (aktif -> archived); data lama tidak pernah dihapus.
     */
    private function activatePeriod(Request $request, int $periodId): void
    {
        $target = ManagementPeriod::find($periodId);

        if (! $target || $target->status === 'active') {
            return;
        }

        DB::transaction(function () use ($target) {
            ManagementPeriod::query()->where('status', 'active')->update(['status' => 'archived']);
            $target->update(['status' => 'active']);
        });

        audit('update', 'Menetapkan periode kepengurusan aktif: ' . $target->name, $target);
    }
}
