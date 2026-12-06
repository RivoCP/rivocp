<?php

namespace App\Http\Controllers;

use App\Models\LoginToken;
use App\Models\RivoUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OneTimeLoginController extends Controller
{
    public function consume(Request $request, string $token): RedirectResponse
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            abort(403, 'Invalid login token.');
        }

        $hash = hash('sha256', $token);
        $record = LoginToken::query()
            ->where('token_hash', $hash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $record) {
            abort(403, 'Login token is invalid or expired.');
        }

        $user = RivoUser::query()->where('userid', $record->sys_user_id)->where('active', 1)->first();
        if (! $user) {
            abort(403, 'User account is inactive.');
        }

        // Atomic single-use claim prevents TOCTOU replay race conditions under concurrent requests
        $claimed = LoginToken::query()
            ->where('id', $record->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        if ($claimed !== 1) {
            abort(403, 'Login token has already been used.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/admin');
    }
}
