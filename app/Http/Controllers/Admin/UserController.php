<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Manajemen akun pengguna (sistem). Rute dijaga permission:users.manage.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->with('roles')->withCount('activityLogs');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%"));
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('code', $request->input('role')));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'aktif');
        }

        if ($request->filled('tautan')) {
            $request->input('tautan') === 'ada'
                ? $query->whereHas('member')
                : $query->doesntHave('member');
        }

        return view('admin.users.index', [
            'users' => $query->orderByDesc('created_at')->paginate(15)->withQueryString(),
            'roles' => Role::query()->orderBy('level')->get(),
            'filters' => $request->only(['q', 'role', 'status', 'tautan']),
            'totalUser' => User::count(),
            'totalAktif' => User::where('is_active', true)->count(),
            'totalNonAktif' => User::where('is_active', false)->count(),
            'tanpaAnggota' => User::doesntHave('member')->count(),
        ]);
    }

    public function create()
    {
        return view('admin.users.create', [
            'user' => new User(['is_active' => true]),
            'roles' => Role::query()->withCount('permissions')->orderBy('level')->get(),
            'members' => $this->unlinkedMembers(),
            'selectedRoles' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:filter', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
            'member_id' => ['nullable', 'integer', Rule::exists('members', 'id')],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'Email sudah terdaftar sebagai akun lain.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = DB::transaction(function () use ($request, $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            $user->roles()->sync($this->normalizeRoles($request, $data['roles'] ?? []));
            $this->linkMember($user, $data['member_id'] ?? null);

            return $user;
        });

        audit('create', 'Membuat akun pengguna ' . $user->email, $user);

        return redirect()->route('admin.users.index')->with('success', 'Akun ' . $user->email . ' berhasil dibuat.');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => Role::query()->withCount('permissions')->orderBy('level')->get(),
            'members' => $this->unlinkedMembers($user),
            'selectedRoles' => $user->roles->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:filter', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
            'member_id' => ['nullable', 'integer', Rule::exists('members', 'id')],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'Email sudah dipakai akun lain.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $roleIds = $this->normalizeRoles($request, $data['roles'] ?? []);

        if ($user->isSuperAdmin() && ! in_array($this->superAdminRoleId(), array_map('intval', $roleIds), true)) {
            throw ValidationException::withMessages([
                'roles' => 'Role Super Admin tidak boleh dilepas dari akun ini — akun terakhir pemegang hak penuh.',
            ]);
        }

        DB::transaction(function () use ($request, $user, $data, $roleIds) {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->is_active = $request->boolean('is_active', true);
            $user->save();

            $user->roles()->sync($roleIds);
            $user->forgetPermissionCache();

            $this->linkMember($user, $data['member_id'] ?? null);
        });

        audit('update', 'Memperbarui akun pengguna ' . $user->email, $user);

        return redirect()->route('admin.users.index')->with('success', 'Akun ' . $user->email . ' diperbarui.');
    }

    public function toggleActive(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->is_active && $user->isSuperAdmin()) {
            $superAdminRoleId = $this->superAdminRoleId();
            $masihAda = $superAdminRoleId
                ? User::query()->where('is_active', true)->where('id', '!=', $user->id)
                    ->whereHas('roles', fn ($q) => $q->where('id', $superAdminRoleId))->exists()
                : false;

            if (! $masihAda) {
                return back()->with('error', 'Akun ini satu-satunya Super Admin aktif. Nonaktifkan akun Super Admin lain terlebih dahulu.');
            }
        }

        $user->update(['is_active' => ! $user->is_active]);
        $user->forgetPermissionCache();

        audit('update', ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan') . ' akun ' . $user->email, $user);

        return back()->with('success', 'Akun ' . $user->email . ' ' . ($user->is_active ? 'diaktifkan' : 'dinodeaktifkan') . '.');
    }

    /**
     * Hard delete hanya untuk akun non-sistem tanpa tautan anggota.
     * Akun terkait data anggota / role sistem hanya dinonaktifkan (soft).
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Akun yang sedang Anda pakai tidak dapat dihapus.');
        }

        $punyaAnggota = $user->member !== null;
        $sistem = $user->roles()->where('is_system', true)->exists();

        if ($punyaAnggota || $sistem) {
            $user->update(['is_active' => false]);
            $user->forgetPermissionCache();

            audit('update', 'Menonaktifkan akun ' . $user->email . ' (hapus dibatasi: ' . ($punyaAnggota ? 'tautan anggota' : 'akun sistem') . ')', $user);

            return back()->with('error', 'Akun ' . $user->email . ' tidak dapat dihapus permanen ('
                . ($punyaAnggota ? 'tertaut dengan data anggota' : 'akun/role sistem') . '). Akun dinonaktifkan.');
        }

        $email = $user->email;

        DB::transaction(function () use ($user) {
            $user->roles()->detach();
            $user->notificationsLog()->delete();
            $user->delete();
        });

        audit('delete', 'Menghapus akun ' . $email, $user);

        return back()->with('success', 'Akun ' . $email . ' dihapus permanen.');
    }

    // ---------------------------------------------------------------- Helper privat

    /** Anggota yang belum punya akun (kecuali milik $user sendiri saat edit). */
    private function unlinkedMembers(?User $user = null): array
    {
        return Member::query()
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user?->id))
            ->orderBy('full_name')
            ->pluck('full_name', 'id')
            ->all();
    }

    private function superAdminRoleId(): ?int
    {
        $id = Role::query()->where('code', 'super-admin')->value('id');

        return $id ? (int) $id : null;
    }

    /** Selalu sisakan minimal satu role: default role 'anggota' bila tidak ada yang dicentang. */
    private function normalizeRoles(Request $request, array $roleIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $roleIds)));

        if ($ids) {
            return $ids;
        }

        $default = Role::query()->where('code', 'anggota')->value('id');

        return $default ? [(int) $default] : [];
    }

    /** Tautkan/putus tautan anggota dan sinkron email + phone ke data anggota. */
    private function linkMember(User $user, ?int $memberId): void
    {
        $memberId = $memberId ?: null;

        Member::query()->where('user_id', $user->id)->where('id', '!=', $memberId ?? 0)
            ->update(['user_id' => null]);

        if (! $memberId) {
            return;
        }

        $member = Member::find($memberId);

        if (! $member) {
            return;
        }

        $member->update([
            'user_id' => $user->id,
            'email' => $member->email ?: $user->email,
            'phone' => $member->phone ?: $user->phone,
        ]);
    }
}
