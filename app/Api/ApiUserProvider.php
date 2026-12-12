<?php

namespace App\Api;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

/**
 * Relit le compte dans l'API, au plus toutes les 15 secondes : un changement de droits ou une désactivation
 * se voit presque tout de suite dans le menu. L'API, elle, vérifie les droits à chaque appel.
 */
class ApiUserProvider implements UserProvider
{
    private const TTL = 15;

    public function __construct(private ApiClient $api) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        if (! $this->api->hasToken()) {
            return null;
        }
        $kept = session('member');
        if ($kept && $kept['at'] > now()->timestamp - self::TTL) {
            return new ApiMember($kept['data']);
        }

        try {
            return self::keep($this->api->get('me')['data']);
        } catch (ApiException $e) {
            return $e->endsSession() ? null : throw $e;
        }
    }

    /** Après la connexion, ou une action qui change le compte (disponibilité). */
    public static function keep(array $member): ApiMember
    {
        session()->put('member', ['at' => now()->timestamp, 'data' => $member]);

        return new ApiMember($member);
    }

    public static function forget(): void
    {
        session()->forget('member');
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void {}

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        return null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return false;
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void {}
}
