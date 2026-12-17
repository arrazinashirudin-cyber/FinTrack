<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ResponseException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    private const LINK_USER_SESSION_KEY = 'google_oauth_link_user_id';

    public function redirect(Request $request): RedirectResponse
    {
        $isLinking = $request->user() instanceof User;

        if ($isLinking) {
            if ($request->user()->google_id !== null) {
                return redirect()->route('profile.edit');
            }

            $request->session()->put(self::LINK_USER_SESSION_KEY, $request->user()->getKey());
        } else {
            $request->session()->forget(self::LINK_USER_SESSION_KEY);
        }

        try {
            return $this->googleRedirect();
        } catch (Throwable $exception) {
            $this->logFailure('oauth_redirect', $exception);
            $request->session()->forget(self::LINK_USER_SESSION_KEY);

            return $this->failedRedirect($isLinking);
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        $linkUserId = $request->session()->pull(self::LINK_USER_SESSION_KEY);
        $isLinking = $linkUserId !== null;

        if ($request->filled('error')) {
            return $this->failedRedirect($isLinking);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            $this->logFailure('google_profile_retrieval', $exception);

            return $this->failedRedirect($isLinking);
        }

        $rawGoogleUser = $googleUser->getRaw();
        $googleId = $googleUser->getId();
        $email = $googleUser->getEmail();

        if (($rawGoogleUser['email_verified'] ?? false) !== true
            || ! is_string($googleId)
            || $googleId === ''
            || ! is_string($email)
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->failedRedirect($isLinking);
        }

        $email = Str::lower($email);

        if ($isLinking && (int) Auth::id() !== (int) $linkUserId) {
            return $this->failedRedirect(true);
        }

        $databaseStage = 'database_transaction';

        try {
            $user = DB::transaction(function () use ($googleUser, $googleId, $email, $linkUserId, $isLinking, &$databaseStage): ?User {
                if ($isLinking) {
                    $databaseStage = 'linked_user_lookup';
                    $user = User::query()->lockForUpdate()->find($linkUserId);

                    if (! $user instanceof User) {
                        return null;
                    }

                    return $this->linkGoogleAccount($user, $googleId);
                }

                $databaseStage = 'google_account_lookup';
                $user = User::query()->where('google_id', $googleId)->first();

                if ($user instanceof User) {
                    return $user;
                }

                $databaseStage = 'email_account_lookup';
                $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

                if ($user instanceof User) {
                    return $this->linkGoogleAccount($user, $googleId);
                }

                $name = trim((string) $googleUser->getName());

                $databaseStage = 'user_creation';
                $newUser = User::query()->create([
                    'name' => $name !== '' ? $name : Str::before($email, '@'),
                    'email' => $email,
                    'password' => Str::random(64),
                    'avatar' => $googleUser->getAvatar(),
                ]);

                $databaseStage = 'google_identity_save';
                $newUser->google_id = $googleId;
                $newUser->email_verified_at = now();
                $newUser->save();

                return $newUser;
            });
        } catch (QueryException $exception) {
            $this->logFailure($databaseStage, $exception);

            return $this->failedRedirect($isLinking);
        }

        if (! $user instanceof User) {
            return $this->failedRedirect($isLinking);
        }

        if ($isLinking) {
            $request->session()->regenerate();

            return redirect()->route('profile.edit')->with('google_linked', true);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function googleRedirect(): RedirectResponse
    {
        return Socialite::driver('google')->scopes(['email', 'profile'])->redirect();
    }

    private function linkGoogleAccount(User $user, string $googleId): ?User
    {
        $googleAccountOwner = User::query()->where('google_id', $googleId)->first();

        if ($googleAccountOwner instanceof User && $googleAccountOwner->isNot($user)) {
            return null;
        }

        if ($user->google_id !== null && $user->google_id !== $googleId) {
            return null;
        }

        if ($user->google_id === null) {
            $user->google_id = $googleId;
            $user->save();
        }

        return $user;
    }

    private function failedRedirect(bool $isLinking = false): RedirectResponse
    {
        return $isLinking
            ? redirect()->route('profile.edit')->with('google_link_error', true)
            : redirect()->route('login')->with('google_error', true);
    }

    private function logFailure(string $stage, Throwable $exception): void
    {
        $context = [
            'stage' => $stage,
            'exception_class' => $exception::class,
        ];

        if ($exception instanceof QueryException) {
            $context['sqlstate'] = is_string($exception->errorInfo[0] ?? null)
                ? $exception->errorInfo[0]
                : null;
            $context['database_code'] = is_numeric($exception->errorInfo[1] ?? null)
                ? (int) $exception->errorInfo[1]
                : null;
        } else {
            $context['error_code'] = $exception->getCode();
        }

        if ($exception instanceof ResponseException) {
            $context['http_status'] = $exception->getResponse()->getStatusCode();
        }

        if ($exception instanceof ConnectException
            && preg_match('/\AcURL error (\d+):/', $exception->getMessage(), $matches) === 1) {
            $curlErrno = (int) $matches[1];
            $context['curl_errno'] = $curlErrno;
            $context['curl_error'] = function_exists('curl_strerror')
                ? curl_strerror($curlErrno)
                : 'cURL connection error';
        }

        Log::error('Google OAuth flow failed.', $context);
    }
}
