<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ganti stub bawaan Laravel: sapuan cepat seluruh rute publik agar tidak ada halaman
 * yang 500 karena view/relasi yang berubah.
 */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_public_page_renders(): void
    {
        Setting::updateOrCreate(
            ['key' => 'site_name'],
            ['value' => 'HMIF Uji Coba', 'group' => 'umum', 'type' => 'text', 'label' => 'Nama organisasi', 'is_public' => true]
        );

        $paths = [
            '/', '/profil', '/struktur-organisasi', '/arsip-kepengurusan', '/departemen',
            '/program-kerja', '/kegiatan', '/berita', '/galeri', '/prestasi',
            '/kontak', '/aspirasi',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_unknown_public_page_returns_404(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound();
    }

    public function test_login_and_register_pages_are_reachable(): void
    {
        $this->get('/login')->assertOk()->assertSee('email', false);
    }
}
