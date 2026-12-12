<?php

namespace App\Http\Middleware;

use App\Api\ApiMember;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ->middleware('right:reply') : le membre doit avoir le droit ; « right » seul : dossier validé suffit.
 * Simple confort d'affichage : l'API applique les mêmes règles à chaque appel.
 */
class OfficineRight
{
    public function handle(Request $request, Closure $next, ?string $right = null): Response
    {
        /** @var ApiMember $member */
        $member = $request->user('officine');
        if (! $member->isValidated()) {
            return redirect()->route('signup.status');
        }
        abort_unless($right === null || $member->can($right), 403, 'Le titulaire ne vous a pas donné ce droit.');

        return $next($request);
    }
}
