<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** ->middleware('right:reply') : le membre doit disposer du droit (le titulaire les a tous). */
class OfficineRight
{
    public function handle(Request $request, Closure $next, string $right): Response
    {
        $u = $request->user('officine');
        if (! $u || ! $u->active) {
            auth('officine')->logout();

            return redirect()->route('login');
        }
        if ($u->pharmacy->status !== 'active' && ! $request->routeIs('signup.*')) {
            return redirect()->route('signup.status');
        }
        abort_unless($u->can($right), 403, 'Ce droit ne vous a pas été accordé par le titulaire.');

        return $next($request);
    }
}
