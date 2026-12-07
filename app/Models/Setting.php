<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value', 'group', 'type', 'label', 'options', 'is_public', 'sort_order'];

    protected $casts = [
        'options' => 'array',
        'is_public' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function cachedAll(): array
    {
        // Tidak ada memo statis di sini: cache store sudah per-request, dan memo statis
        // membuat proses jangka panjang (queue worker, test runner) membaca nilai basi.
        return cache()->rememberForever('settings.all', function () {
            return static::query()->get(['key', 'value'])
                ->mapWithKeys(fn ($row) => [$row->key => static::decode($row->value)])
                ->all();
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::cachedAll()[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $row = static::query()->firstOrNew(['key' => $key]);

        if (! $row->exists) {
            // Kolom `label` NOT NULL: key baru (mis. sebelum seeder dijalankan) butuh isian agar
            // unggah logo/nilai pertama tidak gagal menulis baris.
            $row->fill(['label' => Str::headline($key), 'group' => 'general', 'type' => 'text']);
        }

        $row->value = static::encode($value);
        $row->save();

        static::flush();
    }

    public static function flush(): void
    {
        cache()->forget('settings.all');
    }

    /** Images are stored as paths and rendered as URLs. */
    public static function url(string $key, string $fallback = ''): string
    {
        $value = static::get($key);

        if (! $value) {
            return $fallback;
        }

        return str_starts_with($value, 'http') ? $value : asset('storage/' . ltrim($value, '/'));
    }

    private static function encode(mixed $value): ?string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return is_array($value) ? json_encode($value) : ($value === null ? null : (string) $value);
    }

    private static function decode(?string $value): ?string
    {
        return $value;
    }
}
