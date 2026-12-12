<?php

namespace App\Api;

/**
 * Compteurs du menu (requêtes, mises de côté, messages non lus), lus dans `GET dashboard`.
 * Gardés 30 secondes dans la session pour ne pas rappeler l'API à chaque page.
 */
class Counters
{
    private const TTL = 30;

    public static function get(ApiMember $member): array
    {
        if (! $member->can('home')) {
            return [];
        }
        $kept = session('counters');
        if ($kept && $kept['at'] > now()->timestamp - self::TTL) {
            return $kept['data'];
        }

        // Un compteur absent ne doit jamais empêcher d'afficher la page.
        return rescue(fn () => self::keep(app(ApiClient::class)->get('dashboard')['data']), [], report: false);
    }

    public static function keep(array $dashboard): array
    {
        session()->put('counters', ['at' => now()->timestamp, 'data' => $dashboard]);

        return $dashboard;
    }

    public static function forget(): void
    {
        session()->forget('counters');
    }
}
