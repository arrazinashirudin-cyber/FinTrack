<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilePhotoUploadRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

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
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'string', 'current_password'],
        ], [
            'password.required' => __('profile.delete_password_required'),
            'password.current_password' => __('auth.password'),
        ]);

        $user = $request->user();

        $photo = $user->photo;
        Auth::logout();
        try {
            $deleted = DB::transaction(fn (): bool => $user->delete());
        } catch (Throwable $exception) {
            report($exception);
            Auth::login($user);
            $request->session()->regenerate();

            return Redirect::route('profile.edit')->withErrors([
                'password' => __('profile.delete_failed'),
            ], 'userDeletion');
        }

        if (! $deleted) {
            Auth::login($user);
            $request->session()->regenerate();

            return Redirect::route('profile.edit')->withErrors([
                'password' => __('profile.delete_failed'),
            ], 'userDeletion');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->deleteProfilePhoto($photo);

        return Redirect::to('/');
    }

    /** Handle profile photo upload. */
    public function uploadPhoto(ProfilePhotoUploadRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldPhoto = $user->photo;
        $photoName = Str::uuid()->toString().'.'.$request->file('photo')->extension();
        $directory = public_path('uploads/profile');
        $storedPhoto = 'uploads/profile/'.$photoName;

        try {
            if (is_link(public_path('uploads')) || is_link($directory)) {
                throw new \RuntimeException('Profile photo directory must not be a symbolic link.');
            }

            File::ensureDirectoryExists($directory);
            $request->file('photo')->move($directory, $photoName);

            $user->photo = $storedPhoto;

            if (! $user->save()) {
                $this->deleteProfilePhoto($storedPhoto);

                return Redirect::route('profile.edit')->withErrors([
                    'photo' => __('profile.photo_upload_failed'),
                ]);
            }
        } catch (Throwable $exception) {
            $this->deleteProfilePhoto($storedPhoto);
            report($exception);

            return Redirect::route('profile.edit')->withErrors([
                'photo' => __('profile.photo_upload_failed'),
            ]);
        }

        $this->deleteProfilePhoto($oldPhoto);

        return Redirect::route('profile.edit')->with('status', 'photo-updated');
    }

    /** Delete profile photo. */
    public function deletePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldPhoto = $user->photo;

        try {
            $user->photo = null;

            if (! $user->save()) {
                return Redirect::route('profile.edit')->withErrors([
                    'photo' => __('profile.photo_delete_failed'),
                ]);
            }
        } catch (Throwable $exception) {
            report($exception);

            return Redirect::route('profile.edit')->withErrors([
                'photo' => __('profile.photo_delete_failed'),
            ]);
        }

        $this->deleteProfilePhoto($oldPhoto);

        return Redirect::route('profile.edit')->with('status', 'photo-deleted');
    }

    private function deleteProfilePhoto(?string $storedPhoto): void
    {
        $path = $this->profilePhotoPath($storedPhoto);

        if ($path === null) {
            return;
        }

        try {
            if (! File::delete($path) && File::exists($path)) {
                report(new \RuntimeException('Profile photo file could not be removed.'));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function profilePhotoPath(?string $storedPhoto): ?string
    {
        if ($storedPhoto === null || $storedPhoto === '' || is_link(public_path('uploads'))) {
            return null;
        }

        $directory = public_path('uploads/profile');

        if (is_link($directory)) {
            return null;
        }

        $filename = basename(str_replace('\\', '/', $storedPhoto));

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        $realDirectory = realpath($directory);
        $realPath = realpath($path);

        if ($realDirectory === false || $realPath === false || is_link($path) || ! is_file($realPath)) {
            return null;
        }

        return strcasecmp(dirname($realPath), $realDirectory) === 0 ? $realPath : null;
    }

    /**
     * Update the user's preferred application language.
     */
    public function updateLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(['id', 'en'])],
        ]);

        $locale = $validated['locale'];

        if ($request->user() instanceof User) {
            $request->user()->update(['locale' => $locale]);
        }

        $request->session()->put('locale', $locale);
        Cookie::queue('fintrack_locale', $locale, 60 * 24 * 365);
        App::setLocale($locale);

        return Redirect::back()->with('status', 'locale-updated');
    }
}
