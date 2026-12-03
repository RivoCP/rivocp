<?php

namespace App\Http\Controllers;

use App\Models\IspconfigUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function leave(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('rivocp_impersonator_id');

        if ($impersonatorId) {
            $originalUser = IspconfigUser::where('userid', (int) $impersonatorId)
                ->where('active', 1)
                ->first();

            if ($originalUser) {
                Auth::login($originalUser);
                $request->session()->regenerate();
            }
        }

        return redirect('/admin');
    }
}
