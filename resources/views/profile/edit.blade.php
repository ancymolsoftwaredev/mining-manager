@extends('layouts.app')

@section('title', 'Profile')

@section('content')
    <div class="page-head rise">
        <div>
            <h1>Profile</h1>
            <p>Your picture, name and password.</p>
        </div>
    </div>

    <div class="grid grid-side">
        <div class="stack">
            <form method="POST" action="{{ route('profile.update') }}" class="card form rise rise-1">
                @csrf
                @method('PATCH')
                <div class="card-title"><x-icon name="user" /><h2>Personal details</h2></div>

                <div class="grid grid-2" style="gap: 16px">
                    <div class="field">
                        <label for="name">Full name</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required
                               @class(['input', 'is-invalid' => $errors->has('name')])>
                        @error('name') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" value="{{ $user->email }}" class="input" readonly>
                        <p class="hint">Email changes need verification, so they're not editable here.</p>
                    </div>
                </div>
                <div><button type="submit" class="btn btn-primary"><x-icon name="check" /> Save</button></div>
            </form>

            <form method="POST" action="{{ route('profile.password') }}" class="card form rise rise-2">
                @csrf
                @method('PUT')
                <div class="card-title"><x-icon name="key" /><h2>Change password</h2></div>

                <div class="field">
                    <label for="current_password">Current password</label>
                    <div class="input-wrap">
                        <x-icon name="lock" />
                        <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                               @class(['input', 'is-invalid' => $errors->password->has('current_password')])>
                    </div>
                    @error('current_password', 'password') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                </div>
                <div class="grid grid-2" style="gap: 16px">
                    <div class="field">
                        <label for="new_password">New password</label>
                        <div class="input-wrap">
                            <x-icon name="lock" />
                            <input id="new_password" type="password" name="password" required autocomplete="new-password"
                                   @class(['input', 'is-invalid' => $errors->password->has('password')])>
                            <button type="button" class="act reveal" data-reveal="new_password" aria-label="Show password">
                                <x-icon name="eye" class="eye" /><x-icon name="eye-off" class="eye-off" style="display:none" />
                            </button>
                        </div>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirm new password</label>
                        <div class="input-wrap">
                            <x-icon name="lock" />
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                        </div>
                    </div>
                </div>
                @error('password', 'password') <p class="error"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror
                <div><button type="submit" class="btn btn-dark"><x-icon name="key" /> Update password</button></div>
            </form>
        </div>

        <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="card form rise rise-2" style="align-self: start; text-align: center">
            @csrf
            <div style="margin: 6px auto 4px">
                @if ($user->avatar_path)
                    <img class="avatar xl" src="{{ route('profile.avatar') }}?v={{ md5($user->avatar_path) }}" alt="Your profile picture">
                @else
                    <span class="avatar xl">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                @endif
            </div>
            <div>
                <h2>{{ $user->name }}</h2>
                <p class="muted small">Member since {{ $user->created_at->format('F Y') }}</p>
            </div>

            <label class="dropzone" for="avatar" style="position: relative">
                <img class="preview" alt="">
                <span class="dz-icon"><x-icon name="upload" size="24" /></span>
                <strong>Drop a photo or click to browse</strong>
                <span class="small" data-file-label>JPG, PNG or WebP · max 2 MB</span>
                <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
            </label>
            @error('avatar') <p class="error" style="justify-content: center"><x-icon name="info" size="14" /> {{ $message }}</p> @enderror

            <button type="submit" class="btn btn-primary btn-block"><x-icon name="image" /> Upload picture</button>
            <p class="muted tiny"><x-icon name="shield-check" size="13" /> Re-encoded on our server and stored privately. Original file name is discarded.</p>
        </form>
    </div>
@endsection
