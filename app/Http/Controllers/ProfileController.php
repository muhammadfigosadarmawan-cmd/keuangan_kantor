<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $avatar = $validated['avatar'] ?? null;
        unset($validated['avatar']);
        $user = $request->user();
        $oldAvatarPath = $user->avatar_path;

        if ($avatar) {
            $avatarPath = $avatar->store('avatars', 'local');

            if ($avatarPath === false) {
                abort(500, 'Foto profil gagal disimpan.');
            }

            $validated['avatar_path'] = $avatarPath;
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($avatar && $oldAvatarPath && !Storage::disk('local')->delete($oldAvatarPath)) {
            abort(500, 'Foto profil lama gagal dihapus.');
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function avatar(Request $request)
    {
        $path = $request->user()->avatar_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentType = \in_array($extension, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';

        return response(Storage::disk('local')->get($path))
            ->header('Content-Type', $contentType);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current-password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
