<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Role & hak akses. Definisi permission tetap diambil dari App\Support\Permissions
 * (satu sumber kebenaran) supaya grid di layar ini tidak pernah berbeda dengan Gate.
 */
class RolePermissionController extends Controller
{
    public function index()
    {
        $roles = Role::query()->withCount(['permissions', 'users'])->orderBy('level')->orderBy('name')->get();

        $tanpaRole = User::query()->doesntHave('roles')->count();

        return view('admin.roles.index', [
            'roles' => $roles,
            'totalPermission' => Permission::count(),
            'totalPengguna' => DB::table('role_user')->distinct('user_id')->count('user_id'),
            'tanpaRole' => $tanpaRole,
        ]);
    }

    public function create()
    {
        return view('admin.roles.create', [
            'role' => new Role(['level' => 100, 'is_system' => false]),
            'matrix' => $this->matrix([]),
            'selected' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9\-]+$/', Rule::unique('roles', 'code')],
            'level' => ['required', 'integer', 'min:1', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ], [
            'code.regex' => 'Kode role hanya huruf kecil, angka, dan tanda hubung (mis. koordinator-loka).',
            'code.unique' => 'Kode role sudah dipakai.',
            'level.min' => 'Level minimal 1 (semakin kecil semakin tinggi).',
        ]);

        $actor = $request->user();
        if (! $actor->isSuperAdmin() && (int) $data['level'] <= $actor->highestRoleLevel()) {
            abort(403, 'Anda tidak dapat membuat role dengan level setara atau lebih tinggi dari level Anda.');
        }

        $role = DB::transaction(function () use ($data) {
            $role = Role::create([
                'name' => $data['name'],
                'code' => Str::slug($data['code']),
                'level' => $data['level'],
                'description' => $data['description'] ?? null,
                'is_system' => false, // role buatan pengguna tidak pernah dianggap sistem
            ]);

            $role->permissions()->sync($data['permissions'] ?? []);

            return $role;
        });

        audit('create', 'Membuat role ' . $role->name . ' (' . $role->permissions()->count() . ' permission)', $role);

        return redirect()->route('admin.roles.edit', $role)->with('success', 'Role ' . $role->name . ' dibuat.');
    }

    public function edit(Request $request, Role $role)
    {
        abort_unless($request->user()->canManageRole($role), 403, 'Anda tidak dapat mengelola role dengan level setara atau lebih tinggi.');

        return view('admin.roles.edit', [
            'role' => $role,
            'matrix' => $this->matrix($role->permissions()->pluck('permissions.id')->all()),
            'selected' => $role->permissions()->pluck('slug')->all(),
        ]);
    }

    /** Perubahan nama/deskripsi/level saja; kode & status sistem tidak diubah. */
    public function update(Request $request, Role $role)
    {
        $actor = $request->user();
        abort_unless($actor->canManageRole($role), 403, 'Anda tidak dapat mengubah role dengan level setara atau lebih tinggi.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'integer', 'min:1', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $actor->isSuperAdmin() && (int) $data['level'] <= $actor->highestRoleLevel()) {
            abort(403, 'Anda tidak dapat menaikkan level role menjadi setara atau lebih tinggi dari level Anda.');
        }

        $role->update([
            'name' => $data['name'],
            'level' => $data['level'],
            'description' => $data['description'] ?? null,
        ]);

        $this->flushRoleUsers($role);

        audit('update', 'Memperbarui nama role ' . $role->name, $role);

        return back()->with('success', 'Role ' . $role->name . ' diperbarui.');
    }

    public function syncPermissions(Request $request, Role $role)
    {
        abort_unless($request->user()->canManageRole($role), 403, 'Anda tidak dapat mengubah hak akses role dengan level setara atau lebih tinggi.');

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['permissions'] ?? [])));

        // Kirim form tanpa satu pun kotak tercentang akan menghapus seluruh hak akses role.
        // Untuk role sistem (10 role bawaan) itu berarti merusak struktur organisasi akses,
        // jadi ditolak; role buatan pengguna boleh memang tidak punya permission.
        if ($ids === [] && $role->is_system) {
            return back()->with('error', 'Role sistem ' . $role->name . ' tidak boleh dibuat tanpa hak akses sama sekali.');
        }

        DB::transaction(function () use ($role, $ids) {
            $role->permissions()->sync($ids);
        });

        $dipengaruhi = $this->flushRoleUsers($role);

        audit('update', 'Menyinkron ' . count($ids) . ' permission untuk role ' . $role->name, $role);

        return back()->with('success', 'Hak akses role ' . $role->name . ' disimpan (' . $dipengaruhi . ' akun disegarkan).');
    }

    public function destroy(Request $request, Role $role)
    {
        abort_unless($request->user()->canManageRole($role), 403, 'Anda tidak dapat menghapus role dengan level setara atau lebih tinggi.');

        if ($role->is_system) {
            return back()->with('error', 'Role sistem ' . $role->name . ' tidak dapat dihapus.');
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', 'Role ' . $role->name . ' masih dipakai ' . $role->users()->count() . ' akun. Pindahkan akun tersebut terlebih dahulu.');
        }

        $name = $role->name;

        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->delete();
        });

        audit('delete', 'Menghapus role ' . $name, $role);

        return back()->with('success', 'Role ' . $name . ' dihapus.');
    }

    // ---------------------------------------------------------------- Helper privat

    /**
     * Susun grid permission per modul: [modul => [[id, slug, name, checked], ...]].
     */
    private function matrix(array $selectedIds): array
    {
        $rows = Permission::query()->get(['id', 'slug', 'name', 'module'])->keyBy('slug');
        $matrix = [];

        foreach (Permissions::MODULES as $module => $slugs) {
            foreach ($slugs as $slug => $description) {
                $permission = $rows->get($slug);

                if (! $permission) {
                    continue; // permission belum ada di tabel (mis. belum disear)
                }

                $matrix[$module][] = [
                    'id' => $permission->id,
                    'slug' => $slug,
                    'name' => $description,
                    'checked' => in_array($permission->id, array_map('intval', $selectedIds), true),
                ];
            }
        }

        return $matrix;
    }

    /** Buang cache permission seluruh pengguna pada role ini. */
    private function flushRoleUsers(Role $role): int
    {
        $users = $role->users()->get();

        foreach ($users as $user) {
            $user->forgetPermissionCache();
        }

        return $users->count();
    }
}
