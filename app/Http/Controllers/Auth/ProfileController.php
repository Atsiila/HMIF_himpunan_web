<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\FileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->getKey())],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => FileStorage::validationRules('image'),
        ]);

        if ($request->hasFile('avatar')) {
            FileStorage::delete($user->avatar);
            $data['avatar'] = FileStorage::store($request->file('avatar'), 'avatars', 'image');
        }

        $user->update($data);

        if ($user->member) {
            $user->member->update(['email' => $data['email'], 'phone' => $data['phone'] ?? $user->member->phone]);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password berhasil diganti.');
    }
}
