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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /** Handle profile photo upload. */
    public function uploadPhoto(ProfilePhotoUploadRequest $request): RedirectResponse
    {
        $user = Auth::user();

        // Delete old photo if exists
        if ($user->photo && File::exists(public_path('uploads/profile/' . str_replace('uploads/profile/', '', $user->photo)))) {
            File::delete(public_path('uploads/profile/' . str_replace('uploads/profile/', '', $user->photo)));
        }

        // Store new photo with safe filename
        $photoName = Str::slug($user->name . '_') . uniqid() . '.' . $request->photo->extension();

        $request->photo->move(public_path('uploads/profile'), $photoName);

        // Update user photo path
        $user->photo = 'uploads/profile/' . $photoName;
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'photo-updated');
    }

    /** Delete profile photo. */
    public function deletePhoto(Request $request): RedirectResponse
    {
        $user = Auth::user();

        // Delete photo if exists
        if ($user->photo && File::exists(public_path('uploads/profile/' . str_replace('uploads/profile/', '', $user->photo)))) {
            File::delete(public_path('uploads/profile/' . str_replace('uploads/profile/', '', $user->photo)));
        }

        // Clear photo path
        $user->photo = null;
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'photo-deleted');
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
