<?php

namespace Tests;

use App\Api\ApiMember;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Assert;

abstract class TestCase extends BaseTestCase
{
    /**
     * Réponses de l'API simulée : « MÉTHODE chemin » => [statut, corps], ou null si elle ne répond pas.
     * Chemins relatifs à /pharmacy ; « / » devant pour les autres (GET /organismes).
     */
    protected array $api = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['rapidpharma.api.url' => 'http://api.test/api/v1']);
        $this->api = [
            'GET dashboard' => [200, ['data' => $this->dashboard()]],
            'GET notifications' => [200, ['data' => [], 'unread_count' => 0]],
        ];

        Http::fake(function (Request $request) {
            $call = $request->method().' '.$this->path($request);
            Assert::assertArrayHasKey($call, $this->api, "Appel non prévu : {$call}");

            return $this->api[$call] === null
                ? throw new ConnectionException('API injoignable')
                : Http::response($this->api[$call][1], $this->api[$call][0]);
        });
    }

    protected function path(Request $request): string
    {
        $path = (string) str($request->url())->after('/api/v1/')->before('?');

        return str_starts_with($path, 'pharmacy/') ? substr($path, 9) : '/'.$path;
    }

    /** Vérifie qu'un appel est parti vers l'API, avec ce corps JSON s'il est donné. */
    protected function assertCalled(string $call, ?array $body = null): void
    {
        Http::assertSent(fn (Request $request) => $request->method().' '.$this->path($request) === $call && ($body === null || $request->data() == $body));
    }

    protected function list(array $data = [], array $extra = []): array
    {
        return ['data' => $data, 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => count($data)]] + $extra;
    }

    protected function dashboard(array $data = []): array
    {
        return $data + [
            'today' => ['codes' => 0, 'requests' => 0, 'answer_seconds' => null],
            'requests' => 0,
            'reservations' => ['to_confirm' => 0, 'to_pickup' => 0],
            'conversations' => ['open' => 0, 'unread' => 0],
            'box' => null,
        ];
    }

    /** Membre tel que l'API le renvoie. Le titulaire a tous les droits. */
    protected function member(string $role = 'titulaire', ?array $rights = null, string $status = 'active'): array
    {
        return [
            'id' => $role === 'titulaire' ? 1 : 2, 'name' => $role === 'titulaire' ? 'Awa Koné' : 'Yao Serge', 'phone' => '0758171619', 'email' => null,
            'role' => $role, 'rights' => $rights ?? array_keys(config('rights')),
            'pharmacy' => ['code' => 'OFF-0102', 'name' => 'Pharmacie Les Flamboyants', 'status' => $status, 'review_note' => null, 'available' => true],
        ];
    }

    /** Ouvre une session comme après une vraie connexion. */
    protected function signIn(string $role = 'titulaire', ?array $rights = null, string $status = 'active'): ApiMember
    {
        $member = $this->member($role, $rights, $status);
        $this->api['GET me'] = [200, ['data' => $member]];
        $this->withSession(['api_token' => encrypt('jeton-api')])->actingAs($account = new ApiMember($member), 'officine');

        return $account;
    }
}
