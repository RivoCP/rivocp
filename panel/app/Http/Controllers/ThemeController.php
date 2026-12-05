<?php

namespace App\Http\Controllers;

use App\Support\PanelTheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class ThemeController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'string', 'in:' . implode(',', PanelTheme::keys())],
        ]);

        $theme = (string) $validated['theme'];
        $request->session()->put(PanelTheme::COOKIE_NAME, $theme);

        // Persist theme preference for 1 year (Secure when served over HTTPS, HttpOnly, SameSite=Lax)
        Cookie::queue(cookie(
            name: PanelTheme::COOKIE_NAME,
            value: $theme,
            minutes: 60 * 24 * 365,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));

        return back();
    }
}
