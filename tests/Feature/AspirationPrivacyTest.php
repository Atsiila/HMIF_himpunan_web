<?php

namespace Tests\Feature;

use App\Models\Aspiration;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AspirationPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = [
        'category' => 'kritik',
        'title' => 'Jadwal rapat sering berubah',
        'content' => 'Mohon jadwal rapat dikonfirmasi lebih awal agar kami bisa menyiapkan diri.',
        'website' => '',
    ];

    /**
     * Identitas pelapor tidak pernah diminta kecuali form memang dibuka dengan
     * mode terang, jadi sebagian besar test hanya menambah beberapa kolom.
     */
    private function payload(array $overrides = []): array
    {
        return array_merge(self::BASE, $overrides);
    }

    private function superAdmin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create(['email' => 'super@example.test']);
        $user->roles()->attach(Role::where('code', 'super-admin')->value('id'));

        return $user->fresh();
    }

    public function test_anonymous_submission_does_not_store_the_reporter_identity(): void
    {
        $this->post('/aspirasi', $this->payload([
            'is_anonymous' => '1',
            'name' => 'Pelapor Rahasia',
            'email' => 'rahasia@example.test',
        ]))->assertSessionHasNoErrors();

        $aspiration = Aspiration::sole();

        $this->assertTrue($aspiration->is_anonymous);
        $this->assertNull($aspiration->name);
        $this->assertNull($aspiration->email);
        $this->assertNull($aspiration->ip_address);
        $this->assertNull($aspiration->member_id);
    }

    public function test_administration_screen_never_shows_the_anonymous_identity(): void
    {
        $admin = $this->superAdmin();

        $this->post('/aspirasi', $this->payload([
            'is_anonymous' => '1',
            'name' => 'Pelapor Rahasia',
            'email' => 'rahasia@example.test',
        ]));

        $this->actingAs($admin)
            ->get('/admin/aspirasi')
            ->assertOk()
            ->assertSee('Jadwal rapat sering berubah')
            ->assertDontSee('rahasia@example.test')
            ->assertDontSee('Pelapor Rahasia');
    }

    public function test_named_submission_keeps_the_reporter_identity(): void
    {
        $this->post('/aspirasi', $this->payload([
            'is_anonymous' => '0',
            'name' => 'Nama Anggota',
            'email' => 'terang@example.test',
        ]))->assertSessionHasNoErrors();

        $aspiration = Aspiration::sole();

        $this->assertFalse($aspiration->is_anonymous);
        $this->assertSame('Nama Anggota', $aspiration->name);
        $this->assertSame('terang@example.test', $aspiration->email);
    }

    public function test_named_submission_requires_identity(): void
    {
        $this->post('/aspirasi', $this->payload(['is_anonymous' => '0']))
            ->assertSessionHasErrors(['name', 'email']);

        $this->assertDatabaseCount('aspirations', 0);
    }

    public function test_honeypot_filled_by_a_bot_is_rejected(): void
    {
        $this->post('/aspirasi', $this->payload([
            'is_anonymous' => '1',
            'website' => 'http://spam.test',
        ]))->assertSessionHasErrors('website');

        $this->assertDatabaseCount('aspirations', 0);
    }

    public function test_content_shorter_than_the_minimum_is_rejected(): void
    {
        $this->post('/aspirasi', $this->payload([
            'is_anonymous' => '1',
            'content' => 'terlalu pendek',
        ]))->assertSessionHasErrors('content');

        $this->assertSame(0, Aspiration::count());
    }
}
