<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Hak akses diuji pada middleware/authorization, bukan pada menu yang disembunyikan:
 * setiap penolakan di bawah ini terjadi di server sebelum view sempat dirender.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(string $roleCode): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', $roleCode)->value('id'));

        return $user->fresh();
    }

    public function test_guest_is_redirected_out_of_management_and_member_areas(): void
    {
        foreach (['/admin', '/admin/keuangan', '/member', '/member/aspirasi'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_anggota_can_read_announcements_but_not_finance_or_members(): void
    {
        $anggota = $this->userWith('anggota');

        $this->actingAs($anggota)->get('/admin/pengumuman')->assertOk();
        $this->actingAs($anggota)->get('/admin/keuangan')->assertForbidden();
        $this->actingAs($anggota)->get('/admin/anggota')->assertForbidden();
        $this->actingAs($anggota)->get('/admin/laporan/keuangan')->assertForbidden();
    }

    public function test_bendahara_sees_finance_but_not_member_management(): void
    {
        $bendahara = $this->userWith('bendahara');

        $this->actingAs($bendahara)->get('/admin/keuangan')->assertOk();
        $this->actingAs($bendahara)->get('/admin/anggota/create')->assertForbidden();
    }

    public function test_super_admin_bypasses_individual_permission_checks(): void
    {
        $super = $this->userWith('super-admin');

        $this->actingAs($super)->get('/admin/keuangan')->assertOk();
        $this->actingAs($super)->get('/admin/pengguna')->assertOk();
    }

    public function test_deactivated_account_is_signed_out_of_the_management_area(): void
    {
        $user = $this->userWith('pengurus');
        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_system_role_cannot_be_left_without_any_permission(): void
    {
        $super = $this->userWith('super-admin');
        $target = Role::where('code', 'pengurus')->value('id');
        $before = Role::find($target)->permissions()->count();

        $this->actingAs($super)
            ->put("/admin/role/{$target}/permissions", ['permissions' => []])
            ->assertSessionHas('error');

        $this->assertSame($before, Role::find($target)->permissions()->count());
    }
}
