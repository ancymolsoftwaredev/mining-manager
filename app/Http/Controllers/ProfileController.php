<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAvatarRequest;
use App\Services\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $request->user()->update($data);

        return redirect()->route('profile.edit')->with('status', 'Name updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('status', 'Password changed.');
    }

    public function updateAvatar(UpdateAvatarRequest $request, AvatarService $avatars): RedirectResponse
    {
        $avatars->replace($request->user(), $request->file('avatar'));

        return redirect()->route('profile.edit')->with('status', 'Profile picture updated.');
    }

    /**
     * Avatars live outside public/, so they're served through here with a
     * fixed content type. The browser can't be talked into treating the file
     * as anything other than a JPEG.
     */
    public function avatar(Request $request): StreamedResponse
    {
        $path = $request->user()->avatar_path;
        $disk = Storage::disk(AvatarService::DISK);

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, 'avatar.jpg', [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
