<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @var list<string>
     */
    private array $supported = ['id', 'en'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $user = $request->user();

        if ($user !== null && in_array($user->locale, $this->supported, true)) {
            if ($request->session()->get('locale') !== $user->locale) {
                $request->session()->put('locale', $user->locale);
            }

            if ($request->cookie('fintrack_locale') !== $user->locale) {
                Cookie::queue('fintrack_locale', $user->locale, 60 * 24 * 365);
            }

            return $user->locale;
        }

        $sessionLocale = $request->session()->get('locale');

        if (is_string($sessionLocale) && in_array($sessionLocale, $this->supported, true)) {
            return $sessionLocale;
        }

        $cookieLocale = $request->cookie('fintrack_locale');

        if (is_string($cookieLocale) && in_array($cookieLocale, $this->supported, true)) {
            return $cookieLocale;
        }

        return 'id';
    }
}
