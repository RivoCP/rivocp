<?php

namespace App\Http\Middleware;

use App\Support\PanelTheme;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserTheme
{
    public function handle(Request $request, Closure $next): Response
    {
        PanelTheme::applyToCurrentPanel($request);

        return $next($request);
    }
}
