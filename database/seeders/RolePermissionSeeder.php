<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Permissions::MODULES as $module => $slugs) {
            foreach ($slugs as $slug => $label) {
                Permission::updateOrCreate(['slug' => $slug], ['name' => $label, 'module' => $module]);
            }
        }

        $roles = [
            ['Super Admin', 'super-admin', 1],
            ['Ketua Umum', 'ketua-umum', 2],
            ['Wakil Ketua', 'wakil-ketua', 3],
            ['Sekretaris', 'sekretaris', 4],
            ['Bendahara', 'bendahara', 5],
            ['Kepala Departemen', 'kepala-departemen', 6],
            ['Kepala Divisi', 'kepala-divisi', 7],
            ['Pengurus', 'pengurus', 8],
            ['Anggota', 'anggota', 9],
            ['Alumni', 'alumni', 10],
        ];

        foreach ($roles as [$name, $code, $level]) {
            Role::updateOrCreate(['code' => $code], [
                'name' => $name,
                'level' => $level,
                'is_system' => true,
                'description' => "Role bawaan HMIF: {$name}",
            ]);
        }

        $this->syncPermissions();
    }

    /** Rebuild role→permission links from the declared defaults. */
    public function syncPermissions(): void
    {
        $all = Permission::pluck('id', 'slug');

        DB::table('permission_role')->delete();

        foreach (Permissions::ROLE_DEFAULTS as $code => $slugs) {
            $role = Role::where('code', $code)->first();
            if (! $role) {
                continue;
            }

            $ids = $slugs === ['*'] ? $all->values()->all() : $all->only($slugs)->values()->all();

            DB::table('permission_role')->insert(
                collect($ids)->map(fn ($id) => ['role_id' => $role->id, 'permission_id' => $id])->all()
            );
        }
    }
}
