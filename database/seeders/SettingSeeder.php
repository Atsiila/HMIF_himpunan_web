<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Every value here is a clearly-marked placeholder; Super Admin edits them at
 * Admin → Pengaturan. Nothing pretends to be verified official HMIF data.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['site_name', 'Himpunan Mahasiswa Teknik Informatika', 'general', 'text', 'Nama Organisasi'],
            ['site_short_name', 'HMIF', 'general', 'text', 'Nama Singkat'],
            ['site_tagline', 'Berkarya, Berinovasi, Bermanfaat', 'general', 'text', 'Slogan / Tagline'],
            ['site_description', 'Website resmi himpunan mahasiswa Teknik Informatika. (Data contoh — silakan ganti dengan informasi resmi organisasi melalui halaman Pengaturan.)', 'general', 'textarea', 'Deskripsi Organisasi'],
            ['site_logo', null, 'general', 'image', 'Logo Organisasi'],
            ['site_favicon', null, 'general', 'image', 'Favicon'],

            ['site_email', 'hmif@contoh-universitas.ac.id', 'contact', 'text', 'Email Resmi'],
            ['site_phone', '0812-0000-0000', 'contact', 'text', 'Nomor Kontak'],
            ['site_address', 'Gedung Fakultas, Jl. Contoh No. 1 (alamat placeholder)', 'contact', 'textarea', 'Alamat Sekretariat'],
            ['site_instagram', 'https://instagram.com/', 'contact', 'text', 'Instagram'],
            ['site_youtube', null, 'contact', 'text', 'YouTube'],
            ['site_tiktok', null, 'contact', 'text', 'TikTok'],
            ['site_linkedin', null, 'contact', 'text', 'LinkedIn'],
            ['site_github', null, 'contact', 'text', 'GitHub'],

            ['theme_primary', '#2f81fd', 'theme', 'color', 'Warna Utama'],
            ['theme_accent', '#38bdf8', 'theme', 'color', 'Warna Aksen'],
            ['theme_nav', '#0b1533', 'theme', 'color', 'Warna Navy'],

            ['hero_title', 'Himpunan Mahasiswa Teknik Informatika', 'homepage', 'text', 'Judul Hero'],
            ['hero_subtitle', 'Wadah pengembangan kompetensi, karakter, dan jejaring mahasiswa Teknik Informatika.', 'homepage', 'textarea', 'Sub Judul Hero'],
            ['home_show_statistics', '1', 'homepage', 'boolean', 'Tampilkan Bagian Statistik'],
            ['home_show_departments', '1', 'homepage', 'boolean', 'Tampilkan Bagian Departemen'],
            ['home_show_gallery', '1', 'homepage', 'boolean', 'Tampilkan Bagian Galeri'],
            ['home_show_achievements', '1', 'homepage', 'boolean', 'Tampilkan Bagian Prestasi'],
            ['public_show_period_archive', '1', 'homepage', 'boolean', 'Publikasikan Arsip Periode Lama'],

            ['footer_description', 'Himpunan mahasiswa yang mengembangkan potensi akademik, organisasi, dan profesional mahasiswa Teknik Informatika. (Teks contoh.)', 'footer', 'textarea', 'Deskripsi Footer'],
            ['footer_copyright', 'Seluruh hak cipta dilindungi.', 'footer', 'text', 'Teks Copyright'],

            ['about_history', 'Cerita singkat berdirinya organisasi. Data ini merupakan placeholder dan wajib diganti dengan sejarah resmi HMIF.', 'profile', 'textarea', 'Sejarah Singkat'],
            ['about_mission_statement', 'Menjadikan himpunan sebagai ruang tumbuh yang inklusif, inovatif, dan berdaya saing. (Placeholder.)', 'profile', 'textarea', 'Ringkasan Visi'],
        ];

        $order = 0;

        foreach ($defaults as [$key, $value, $group, $type, $label]) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $group,
                    'type' => $type,
                    'label' => $label,
                    'is_public' => ! str_starts_with($key, 'finance_'),
                    'sort_order' => $order++,
                ]
            );
        }

        Setting::flush();
    }
}
