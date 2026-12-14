<?php

namespace App\Api;

/**
 * Cloche de l'en-tête : dernières notifications du membre, gardées 30 secondes dans la session.
 * Une notification indisponible ne doit jamais empêcher d'afficher la page.
 */
class Notifications
{
    private const TTL = 30;

    /** [icône, fond, couleur, écran] selon le type de notification. */
    public const LOOK = [
        'request.new' => ['inbox', '#FDF0DE', '#A85400', 'requests.index'],
        'reservation.new' => ['inventory', '#FDF0DE', '#A85400', 'reservations.index'],
        'reservation.expired' => ['event_busy', '#F1F5F4', '#55676C', 'reservations.index'],
        'conversation.message' => ['forum', '#E8EEFB', '#2F5FB3', 'conversations.index'],
        'garde.planned' => ['calendar_month', '#E3F2EE', '#0B7A68', 'profile.edit'],
        'garde.removed' => ['event_busy', '#F1F5F4', '#55676C', 'profile.edit'],
        'article.published' => ['article', '#E3F2EE', '#0B7A68', 'articles.index'],
        'article.removed' => ['article', '#FFF1EC', '#C2410C', 'articles.index'],
        'box.deposit' => ['recycling', '#E3F2EE', '#0B7A68', 'box.show'],
        'box.near_full' => ['recycling', '#FDF0DE', '#A85400', 'box.show'],
        'box.full' => ['recycling', '#FFF1EC', '#C2410C', 'box.show'],
        'box.collected' => ['local_shipping', '#E3F2EE', '#0B7A68', 'box.show'],
        'pharmacy.status' => ['storefront', '#E3F2EE', '#0B7A68', 'dashboard'],
    ];

    /** @return array{data: list<array>, unread: int} */
    public static function get(): array
    {
        $kept = session('notifications');
        if ($kept && $kept['at'] > now()->timestamp - self::TTL) {
            return $kept['data'];
        }

        return rescue(function () {
            $answer = app(ApiClient::class)->get('notifications');
            $data = ['data' => array_slice($answer['data'], 0, 8), 'unread' => $answer['unread_count']];
            session()->put('notifications', ['at' => now()->timestamp, 'data' => $data]);

            return $data;
        }, ['data' => [], 'unread' => 0], report: false);
    }

    public static function forget(): void
    {
        session()->forget('notifications');
    }

    public static function look(string $type): array
    {
        return self::LOOK[$type] ?? ['notifications', '#F1F5F4', '#55676C', 'dashboard'];
    }
}
