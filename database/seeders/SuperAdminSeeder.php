<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public const DEFAULT_EMAIL = 'superadmin@hmif.local';

    public function run(): void
    {
        $password = env('HMIF_SUPER_ADMIN_PASSWORD') ?: 'password';

        $user = User::firstOrCreate(
            ['email' => self::DEFAULT_EMAIL],
            [
                'name' => 'Super Admin HMIF',
                'password' => Hash::make($password),
            ]
        );

        if ($user->wasRecentlyCreated) {
            $user->forceFill([
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
        }

        $user->roles()->syncWithoutDetaching([Role::where('code', 'super-admin')->value('id')]);
        $user->forgetPermissionCache();

        if (! $user->member) {
            Member::create([
                'nim' => 'HMIF-ADMIN-0000',
                'full_name' => 'Super Admin HMIF',
                'batch' => date('Y'),
                'email' => $user->email,
                'status' => 'aktif',
                'user_id' => $user->id,
            ]);
        }
    }
}
