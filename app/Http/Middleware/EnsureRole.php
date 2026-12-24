<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lejon vetëm rolet e dhëna, p.sh. ->middleware('role:admin,financier') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        abort_unless($request->user()->hasRole(...$allowed), 403, 'Nuk ke leje për këtë veprim.');

        return $next($request);
    }
}
