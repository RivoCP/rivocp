<?php

namespace App\Http\Controllers;

use App\Filament\Pages\UserProfile;
use App\Models\IspconfigUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $locale = (string) $request->input('locale', 'en');
        $allowed = array_keys(UserProfile::availableLanguages());

        if (! in_array($locale, $allowed, true)) {
            $locale = 'en';
        }

        $request->session()->put('rivocp_locale', $locale);

        $user = Auth::user();
        if ($user instanceof IspconfigUser) {
            $user->language = $locale;
            $user->save();
        }

        app()->setLocale($locale);

        return back();
    }
}
