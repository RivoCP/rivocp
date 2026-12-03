<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $locale = $request->session()->get('rivocp_locale')
            ?: $user?->language
            ?: config('app.locale', 'en');

        if (is_string($locale) && preg_match('/^[a-z]{2}$/', $locale)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
