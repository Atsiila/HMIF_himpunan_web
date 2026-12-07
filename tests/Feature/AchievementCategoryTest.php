<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\AchievementCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kategori prestasi tidak lagi hardcode: daftar, nama, dan warnanya dikelola lewat
 * CRUD, sementara achievements.category tetap menyimpan slug agar prestasi lama
 * tidak perlu dimigrasi.
 */
class AchievementCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', 'super-admin')->value('id'));

        return $user->fresh();
    }

    private function limitedUser(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', 'anggota')->value('id'));

        return $user->fresh();
    }

    private function achievement(string $slug): Achievement
    {
        return Achievement::create([
            'title' => 'Juara ' . $slug,
            'level' => 'nasional',
            'category' => $slug,
            'achieved_at' => now()->subDays(),
            'is_published' => true,
        ]);
    }

    public function test_kategori_lama_ada_setelah_migrasi(): void
    {
        foreach (['kompetisi', 'publikasi', 'kreativitas', 'nonkompetisi'] as $slug) {
            $this->assertDatabaseHas('achievement_categories', ['slug' => $slug]);
        }

        $this->assertDatabaseHas('achievement_categories', ['slug' => 'nonkompetisi', 'name' => 'Penghargaan Non-Kompetisi']);
    }

    public function test_kategori_baru_muncul_di_form_dan_di_kartu_publik(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->post(route('admin.achievements.categories.store'), [
            'name' => 'Debat Bahasa Inggris',
            'color' => '#1f9d55',
        ])->assertRedirect();

        $category = AchievementCategory::firstWhere('name', 'Debat Bahasa Inggris');
        $this->assertNotNull($category);
        $this->assertSame('debat-bahasa-inggris', $category->slug);

        $this->actingAs($manager)->get(route('admin.achievements.create'))->assertSee('Debat Bahasa Inggris');

        $this->achievement($category->slug);
        $this->get('/prestasi')->assertSee('Debat Bahasa Inggris', false);
    }

    public function test_kategori_lama_tetap_tersimpan_walau_prestasi_menggunakan_slug_lama(): void
    {
        $manager = $this->manager();
        $this->achievement('kompetisi');

        $this->actingAs($manager)->get('/prestasi')->assertSee('Kompetisi', false);
    }

    public function test_nama_kategori_dapat_diubah_dan_ikut_di_halaman_publik(): void
    {
        $manager = $this->manager();
        $category = AchievementCategory::firstWhere('slug', 'kreativitas');
        $this->achievement($category->slug);

        $this->actingAs($manager)->put(route('admin.achievements.categories.update', $category), [
            'name' => 'Karya Kreatif',
            'color' => '#7b3fe4',
        ])->assertRedirect();

        $category->refresh();
        $this->assertSame('Karya Kreatif', $category->name);
        $this->assertSame('kreativitas', $category->slug, 'slug tidak boleh berubah saat nama diedit');

        $this->get('/prestasi')->assertSee('Karya Kreatif', false)->assertDontSee('Kreativitas', false);
    }

    public function test_kategori_yang_masih_dipakai_tidak_dapat_dihapus(): void
    {
        $manager = $this->manager();
        $category = AchievementCategory::firstWhere('slug', 'publikasi');
        $this->achievement($category->slug);

        $this->actingAs($manager)->delete(route('admin.achievements.categories.destroy', $category))
            ->assertRedirect(route('admin.achievements.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('achievement_categories', ['id' => $category->getKey()]);
        $this->assertDatabaseHas('achievements', ['category' => 'publikasi']);
    }

    public function test_kategori_yang_kosong_dapat_dihapus(): void
    {
        $manager = $this->manager();
        $category = AchievementCategory::firstWhere('slug', 'nonkompetisi');

        $this->actingAs($manager)->delete(route('admin.achievements.categories.destroy', $category))
            ->assertRedirect(route('admin.achievements.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('achievement_categories', ['id' => $category->getKey()]);
    }

    public function test_pengguna_tanpa_izin_konten_ditolak(): void
    {
        $anggota = $this->limitedUser();
        $category = AchievementCategory::firstWhere('slug', 'kompetisi');

        $this->actingAs($anggota)->post(route('admin.achievements.categories.store'), ['name' => 'X', 'color' => '#000000'])
            ->assertForbidden();
        $this->actingAs($anggota)->put(route('admin.achievements.categories.update', $category), ['name' => 'X', 'color' => '#000000'])
            ->assertForbidden();
        $this->actingAs($anggota)->delete(route('admin.achievements.categories.destroy', $category))
            ->assertForbidden();
    }

    public function test_nama_ganda_dan_warna_invalid_ditolak(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->post(route('admin.achievements.categories.store'), [
            'name' => 'Kompetisi',
            'color' => '#2f81fd',
        ])->assertSessionHasErrors('name');

        $this->actingAs($manager)->post(route('admin.achievements.categories.store'), [
            'name' => 'Lomba Debat',
            'color' => 'merah',
        ])->assertSessionHasErrors('color');

        $this->assertDatabaseMissing('achievement_categories', ['name' => 'Lomba Debat']);
    }

    public function test_prestasi_hanya_boleh_memakai_kategori_yang_ada(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->post(route('admin.achievements.store'), [
            'title' => 'Prestasi liar',
            'level' => 'nasional',
            'category' => 'tidak-ada-di-tabel',
            'achieved_at' => now()->subDay()->format('Y-m-d'),
            'is_published' => 1,
        ])->assertSessionHasErrors('category');

        $this->assertDatabaseMissing('achievements', ['title' => 'Prestasi liar']);
    }
}
