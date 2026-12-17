<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PHASE 2 — server-side role authorization.
 *
 * AUTH · 03 requirement 08: "Role berasal dari data sekolah dan otorisasi
 * diperiksa server-side pada setiap resource."
 *
 * The route mapping frame `Mbbu8` declares `/forbidden` with name `errors.403`
 * for "Akses role tidak sesuai", so a mismatch redirects there rather than
 * rendering a bare framework error page.
 *
 * Usage: ->middleware('role:guru') or ->middleware('role:kurikulum,tu').
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $allowed = array_filter(
            array_map(static fn (string $role) => Role::tryFrom($role), $roles)
        );

        if (! in_array($user->role, $allowed, true)) {
            return redirect()->route('errors.403');
        }

        return $next($request);
    }
}
