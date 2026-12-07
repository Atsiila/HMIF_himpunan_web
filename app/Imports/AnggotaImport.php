<?php

namespace App\Imports;

use App\Models\Member;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use RuntimeException;

/**
 * Impor anggota dari xlsx/csv.
 *
 * Header dibersihkan lewat prepareForValidation (column alias → nama kolom kanonik), lalu
 * diuji per baris dengan WithValidation. Baris rusak dilewati (SkipsOnFailure + SkipsOnError)
 * supaya satu baris buruk tidak membatalkan seluruh file. Kepemilikan baris ditentukan NIM:
 * NIM sudah ada → diperbarui, NIM baru → dibuat (firstOrCreate).
 */
class AnggotaImport implements SkipsEmptyRows, SkipsOnError, SkipsOnFailure, ToModel, WithHeadingRow, WithValidation
{
    use SkipsErrors;
    use SkipsFailures;

    /** Alias header yang ditoleransi => nama kolom kanonik. */
    private const ALIASES = [
        'nim' => ['nim', 'no_induk_mahasiswa', 'npm'],
        'nama_lengkap' => ['nama_lengkap', 'nama', 'nama_anggota', 'full_name'],
        'program_studi' => ['program_studi', 'prodi', 'jurusan', 'study_program'],
        'angkatan' => ['angkatan', 'batch', 'tahun_masuk'],
        'email' => ['email', 'surel'],
        'telepon' => ['telepon', 'nomor_telepon', 'no_hp', 'hp', 'phone'],
        'alamat' => ['alamat', 'address'],
        'status' => ['status', 'status_keanggotaan'],
        'jenis_kelamin' => ['jenis_kelamin', 'gender', 'jk'],
        'tanggal_bergabung' => ['tanggal_bergabung', 'bergabung', 'joined_at'],
        'catatan' => ['catatan', 'notes', 'keterangan'],
    ];

    /** Nomor baris spreadsheet (1-based) dari baris yang sedang diolah. */
    private const ROW_KEY = '_baris';

    private int $created = 0;

    private int $updated = 0;

    public function model(array $row): ?Model
    {
        $data = collect(self::ALIASES)->mapWithKeys(
            fn (array $keys, string $canonical) => [$canonical => $this->value($row, $canonical)]
        )->all();

        if ($data['nim'] === '') {
            throw new RuntimeException('NIM kosong.');
        }

        // NIM milik data yang pernah dihapus tetap memegang index unique di database,
        // jadi dilaporkan sebagai kegagalan alih-alih memicu error SQL.
        if (Member::onlyTrashed()->where('nim', $data['nim'])->exists()) {
            throw new RuntimeException(sprintf(
                'NIM %s sudah dipakai anggota yang pernah dihapus. Pulihkan datanya lewat Arsip Anggota sebelum mengimpor.',
                $data['nim']
            ));
        }

        $member = Member::firstOrCreate(['nim' => $data['nim']], $this->payload($data));

        if ($member->wasRecentlyCreated) {
            $this->created++;

            return $member;
        }

        $member->update($this->payload($data));
        $this->updated++;

        return $member;
    }

    /**
     * Normalisasi header (termasuk variasi penamaan) menjadi kolom kanonik + nilai siap pakai.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function prepareForValidation($row, $index)
    {
        $row = is_array($row) ? $row : (array) $row;
        $nim = $this->value($row, 'nim');

        return [
            'nim' => $nim !== '' ? preg_replace('/\s+/', '', $nim) : '',
            'nama_lengkap' => $this->value($row, 'nama_lengkap'),
            'program_studi' => $this->value($row, 'program_studi') ?: 'Teknik Informatika',
            'angkatan' => $this->value($row, 'angkatan') ?: null,
            'email' => $this->value($row, 'email') ?: null,
            'telepon' => $this->value($row, 'telepon') ?: null,
            'alamat' => $this->value($row, 'alamat') ?: null,
            'status' => $this->status($this->value($row, 'status')),
            'jenis_kelamin' => $this->gender($this->value($row, 'jenis_kelamin')),
            'tanggal_bergabung' => $this->dateOrNull($this->value($row, 'tanggal_bergabung')),
            'catatan' => $this->value($row, 'catatan') ?: null,
            self::ROW_KEY => $index,
        ];
    }

    /**
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return [
            'nim' => ['required', 'string', 'max:30'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'program_studi' => ['nullable', 'string', 'max:255'],
            'angkatan' => ['nullable', 'integer', 'min:1990', 'max:' . ((int) date('Y') + 10)],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:aktif,cuti,non_aktif,alumni'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'tanggal_bergabung' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function customValidationAttributes(): array
    {
        return [
            'nim' => 'NIM',
            'nama_lengkap' => 'Nama lengkap',
            'program_studi' => 'Program studi',
            'angkatan' => 'Angkatan',
            'email' => 'Email',
            'telepon' => 'Telepon',
            'alamat' => 'Alamat',
            'status' => 'Status',
            'jenis_kelamin' => 'Jenis kelamin',
            'tanggal_bergabung' => 'Tanggal bergabung',
            'catatan' => 'Catatan',
        ];
    }

    public function createdCount(): int
    {
        return $this->created;
    }

    public function updatedCount(): int
    {
        return $this->updated;
    }

    public function problemCount(): int
    {
        return count($this->failures) + count($this->errors);
    }

    /**
     * Ringkasan baris bermasalah untuk flash message: daftar ['row' => n, 'message' => '...'].
     *
     * @return list<array{row: int, message: string}>
     */
    public function problemRows(int $limit = 6): array
    {
        $problems = [];

        foreach ($this->failures as $failure) {
            $problems[] = [
                'row' => (int) ($failure->values()[self::ROW_KEY] ?? $failure->row()),
                'message' => $failure->attribute() . ': ' . implode(' ', $failure->errors()),
            ];
        }

        foreach ($this->errors as $error) {
            $problems[] = ['row' => 0, 'message' => $error->getMessage()];
        }

        return array_slice($problems, 0, $limit);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        return [
            'full_name' => $data['nama_lengkap'],
            'study_program' => $data['program_studi'] ?: 'Teknik Informatika',
            'batch' => (int) ($data['angkatan'] ?: date('Y')),
            'email' => $data['email'],
            'phone' => $data['telepon'],
            'address' => $data['alamat'],
            'status' => $data['status'] ?: 'aktif',
            'gender' => $data['jenis_kelamin'],
            'joined_at' => $data['tanggal_bergabung'],
            'notes' => $data['catatan'],
        ];
    }

    /**
     * Ambil nilai pertama dari daftar alias header.
     *
     * @param  array<string, mixed>  $row
     */
    private function value(array $row, string $canonical): string
    {
        foreach (self::ALIASES[$canonical] ?? [$canonical] as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return trim((string) $row[$key]);
            }
        }

        return '';
    }

    private function status(string $value): ?string
    {
        $value = strtolower(str_replace([' ', '-'], '_', $value));

        return in_array($value, ['aktif', 'cuti', 'non_aktif', 'alumni'], true) ? $value : ($value === '' ? null : $value);
    }

    private function gender(string $value): ?string
    {
        $map = ['L' => 'L', 'P' => 'P', 'LAKI' => 'L', 'LAKI-LAKI' => 'L', 'LAKI_LAKI' => 'L', 'PRIA' => 'L', 'M' => 'L',
            'PEREMPUAN' => 'P', 'WANITA' => 'P', 'W' => 'P', 'F' => 'P'];

        return $map[strtoupper($value)] ?? $value;
    }

    private function dateOrNull(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime(str_replace('/', '-', $value));

        return $timestamp ? date('Y-m-d', $timestamp) : $value;
    }
}
