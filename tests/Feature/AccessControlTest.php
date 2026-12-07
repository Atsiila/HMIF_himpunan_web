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
        $user->forceFill(['is_active' => false])->save();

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

    public function test_role_permission_seeder_is_idempotent(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $rolesFirst = Role::count();
        $permsFirst = \App\Models\Permission::count();
        $pivotFirst = \Illuminate\Support\Facades\DB::table('permission_role')->count();

        $this->seed(RolePermissionSeeder::class);
        $this->assertSame($rolesFirst, Role::count());
        $this->assertSame($permsFirst, \App\Models\Permission::count());
        $this->assertSame($pivotFirst, \Illuminate\Support\Facades\DB::table('permission_role')->count());
    }

    public function test_inactive_super_admin_cannot_bypass_gate(): void
    {
        $super = $this->userWith('super-admin');
        $super->forceFill(['is_active' => false])->save();
        $super->refresh();

        $this->assertFalse($super->isSuperAdmin());
        $this->assertFalse(\Illuminate\Support\Facades\Gate::forUser($super)->allows('finance.view'));
    }

    public function test_lower_level_role_cannot_edit_higher_or_equal_role(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $usersManageId = \App\Models\Permission::where('slug', 'users.manage')->value('id');

        $ketua = $this->userWith('ketua-umum'); // level 2
        Role::where('code', 'ketua-umum')->first()->permissions()->syncWithoutDetaching([$usersManageId]);
        $ketua->forgetPermissionCache();

        $superRole = Role::where('code', 'super-admin')->first(); // level 1
        $ketuaRole = Role::where('code', 'ketua-umum')->first(); // level 2
        $pengurusRole = Role::where('code', 'pengurus')->first(); // level 8

        $this->actingAs($ketua)->get("/admin/role/{$superRole->id}/edit")->assertForbidden();
        $this->actingAs($ketua)->put("/admin/role/{$ketuaRole->id}", [
            'name' => 'Ketua Hacked',
            'level' => 1,
        ])->assertForbidden();
        $this->actingAs($ketua)->get("/admin/role/{$pengurusRole->id}/edit")->assertOk();
    }

    public function test_profile_update_cannot_mass_assign_is_active(): void
    {
        $anggota = $this->userWith('anggota');

        $this->actingAs($anggota)->patch('/profile', [
            'name' => 'Anggota Updated',
            'email' => $anggota->email,
            'is_active' => false,
        ])->assertRedirect();

        $this->assertTrue($anggota->fresh()->is_active);
    }

    public function test_user_without_dashboard_permission_is_forbidden_from_admin_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customRole = Role::create([
            'name' => 'Tamu Terbatas',
            'code' => 'tamu-terbatas',
            'level' => 99,
            'is_system' => false,
        ]);

        $user = User::factory()->create();
        $user->roles()->attach($customRole->id);

        $this->actingAs($user->fresh())->get('/admin')->assertForbidden();
    }
}
