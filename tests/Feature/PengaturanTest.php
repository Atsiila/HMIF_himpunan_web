<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Layar Pengaturan Super Admin: branding, tema, dan periode aktif.
 * Menjaga perubahan Setting::cachedAll() tetap terbaca setelah disimpan.
 */
class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create(['email' => 'super@example.test']);
        $user->roles()->attach(Role::where('code', 'super-admin')->value('id'));

        $this->actingAs($user->fresh());
    }

    private function setting(string $key, string $value): void
    {
        Setting::create([
            'key' => $key,
            'value' => $value,
            'group' => 'general',
            'type' => 'text',
            'label' => 'Nama organisasi',
            'is_public' => true,
        ]);
    }

    public function test_the_settings_screen_lists_branding_fields(): void
    {
        $this->setting('site_name', 'HMIF Lama');

        $this->get('/admin/pengaturan')->assertOk()->assertSee('Nama organisasi', false);
    }

    public function test_saving_the_site_name_immediately_changes_the_public_homepage(): void
    {
        $this->setting('site_name', 'HMIF Lama');

        $this->get('/')->assertOk()->assertSee('HMIF Lama', false);

        $this->put('/admin/pengaturan', ['settings' => ['site_name' => 'HMIF Baru']])
            ->assertSessionHas('success');

        $this->assertSame('HMIF Baru', Setting::get('site_name'));
        $this->get('/')->assertOk()->assertSee('HMIF Baru', false)->assertDontSee('HMIF Lama', false);
    }

    public function test_an_oversized_logo_is_rejected_by_the_upload_endpoint(): void
    {
        Storage::fake('public');

        $this->post('/admin/pengaturan/logo', [
            'key' => 'site_logo',
            'file' => UploadedFile::fake()->image('logo.png', 10, 10)->size(4096),
        ])->assertSessionHasErrors('file');
    }

    public function test_an_uploaded_svg_logo_is_neutralised_before_it_is_saved(): void
    {
        Storage::fake('public');

        $this->post('/admin/pengaturan/logo', [
            'key' => 'site_logo',
            'file' => UploadedFile::fake()->createWithContent('logo.svg', <<<'SVG'
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 8 8" onload="alert('bocor')">
                  <script>alert('bocor')</script>
                  <circle cx="4" cy="4" r="4" fill="#0B1533"/>
                </svg>
                SVG),
        ])->assertSessionHasNoErrors();

        $path = Setting::get('site_logo');

        self::assertNotNull($path);

        $stored = Storage::disk('public')->get($path);

        self::assertStringNotContainsString('alert(', $stored);
        self::assertStringNotContainsString('onload', $stored);
        self::assertStringContainsString('<circle', $stored);
    }

    public function test_a_non_image_file_cannot_be_uploaded_as_a_logo(): void
    {
        Storage::fake('public');

        $this->post('/admin/pengaturan/logo', [
            'key' => 'site_logo',
            'file' => UploadedFile::fake()->createWithContent('logo.php', "<?php system(\$_GET['c']); ?>"),
        ])->assertSessionHasErrors('file');

        Storage::disk('public')->assertMissing('logo');
    }
}
