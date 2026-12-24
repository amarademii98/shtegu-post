<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Llogaria e çaktivizuar nxirret jashtë edhe nëse ka sesion të hapur. */
class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            abort(401, 'Llogaria është çaktivizuar.');
        }

        return $next($request);
    }
}
