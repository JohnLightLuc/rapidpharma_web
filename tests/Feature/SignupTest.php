<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SignupTest extends TestCase
{
    private array $pharmacy = [
        'name' => 'Pharmacie du Lac', 'agrement' => 'AE-2026-118', 'ville' => 'Abidjan', 'commune' => 'Cocody', 'quartier' => 'Riviera 2',
        'address' => 'Face à la station', 'phone' => '2722445566', 'email' => 'lac@pharmacie.ci', 'lat' => '5.36', 'lng' => '-3.97',
    ];

    public function test_inscription_complete_en_quatre_etapes(): void
    {
        $this->api['GET signup/options'] = [200, ['data' => ['villes' => ['Abidjan', 'Bouaké'], 'communes' => ['Cocody', 'Yopougon']]]];
        $this->api['POST signup/code'] = [200, ['data' => ['phone' => '0707070707', 'expires_in' => 600, 'resend_in' => 30]]];
        $this->api['POST signup/verify'] = [200, ['data' => ['signup_token' => 'jeton-inscription', 'expires_in' => 7200]]];
        $this->api['POST signup'] = [201, ['data' => ['token' => '5|xyz', 'member' => $this->member(status: 'pending')]]];

        $this->get(route('signup.show'))->assertOk()->assertSee('Cocody');
        $this->get(route('signup.show', 3))->assertRedirect(route('signup.show', 1));

        $this->post(route('signup.store', 1), $this->pharmacy)->assertRedirect(route('signup.show', 2));
        $this->post(route('signup.store', 2), ['titulaire' => 'Dr Awa Koné', 'titulaire_ordre' => 'ORD-4421', 'titulaire_phone' => '07 07 07 07 07'])
            ->assertRedirect(route('signup.show', 3));
        $this->assertCalled('POST signup/code', ['phone' => '0707070707']);

        $this->get(route('signup.show', 4))->assertRedirect(route('signup.show', 3));
        $this->post(route('signup.store', 3), ['code' => '123456'])->assertRedirect(route('signup.show', 4));
        $this->assertCalled('POST signup/verify', ['phone' => '0707070707', 'code' => '123456']);

        $this->post(route('signup.store', 4), [
            'autorisation' => UploadedFile::fake()->create('autorisation.pdf', 100, 'application/pdf'),
            'carte_ordre' => UploadedFile::fake()->image('carte.jpg'),
            'facade' => UploadedFile::fake()->image('facade.jpg'),
            'terms' => '1',
        ])->assertRedirect(route('signup.status'));

        Http::assertSent(function (Request $request) {
            if (! str_ends_with($request->url(), '/pharmacy/signup')) {
                return false;
            }
            $parts = collect($request->data())->mapWithKeys(fn ($part) => [$part['name'] => $part['contents']]);

            return $request->isMultipart()
                && $parts['signup_token'] === 'jeton-inscription' && $parts['name'] === 'Pharmacie du Lac' && $parts['commune'] === 'Cocody'
                && $parts['titulaire'] === 'Dr Awa Koné' && $parts['device'] === 'web' && $parts['terms'] === '1'
                && ! $parts->has('titulaire_phone') && $parts->has('autorisation') && $parts->has('carte_ordre') && $parts->has('facade');
        });
        $this->assertSame('5|xyz', decrypt(session('api_token')));
        $this->assertNull(session('signup'));
    }

    public function test_la_position_est_obligatoire(): void
    {
        $this->post(route('signup.store', 1), ['lat' => ''] + $this->pharmacy)->assertSessionHasErrors('lat');
    }

    public function test_un_numero_deja_inscrit_est_signale(): void
    {
        $this->api['POST signup/verify'] = [409, ['error' => 'already_registered', 'message' => 'Ce numéro est déjà rattaché à une pharmacie. Connectez-vous.']];

        $this->withSession(['signup' => $this->pharmacy + ['titulaire' => 'Dr Koné', 'titulaire_ordre' => 'O', 'titulaire_phone' => '0707070707']])
            ->from(route('signup.show', 3))
            ->post(route('signup.store', 3), ['code' => '123456'])
            ->assertRedirect(route('signup.show', 3))
            ->assertSessionHasErrors(['api' => 'Ce numéro est déjà rattaché à une pharmacie. Connectez-vous.']);
    }

    public function test_suivi_avec_complement_demande(): void
    {
        $this->signIn(status: 'more');
        $this->api['GET application'] = [200, ['data' => $this->application('more')]];
        $this->api['POST application'] = [200, ['data' => $this->application('pending')]];

        $this->get(route('signup.status'))->assertOk()
            ->assertSee('Complément demandé')->assertSee('Motif : Photo de façade floue')->assertSee('Envoyer le complément')->assertSee('name="facade"', false);

        $this->post(route('signup.complete'), ['facade' => UploadedFile::fake()->image('facade.jpg')])->assertSessionHas('status');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && str_ends_with($request->url(), '/pharmacy/application') && $request->isMultipart());
    }

    public function test_un_dossier_valide_mene_au_tableau_de_bord(): void
    {
        $this->signIn();
        $this->api['GET application'] = [200, ['data' => $this->application('active')]];

        $this->withSession(['member' => ['at' => now()->timestamp, 'data' => $this->member(status: 'pending')]])
            ->get(route('signup.status'))->assertRedirect(route('dashboard'));
        $this->assertNull(session('member'));
    }

    private function application(string $status): array
    {
        return [
            'code' => 'OFF-0187', 'status' => $status, 'review_note' => $status === 'more' ? 'Photo de façade floue' : null,
            'submitted_at' => now()->subDay()->toIso8601String(), 'validated_at' => null, 'name' => 'Pharmacie du Lac',
            'documents' => [['type' => 'autorisation', 'check' => 'ok'], ['type' => 'carte_ordre', 'check' => 'ok'], ['type' => 'facade', 'check' => $status === 'more' ? 'ko' : 'pending']],
        ];
    }
}
