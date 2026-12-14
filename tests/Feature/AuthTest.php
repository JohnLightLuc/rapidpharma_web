<?php

namespace Tests\Feature;

use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Recevoir le code');
    }

    public function test_le_code_part_au_numero_saisi_sans_espaces(): void
    {
        $this->api['POST auth/code'] = [200, ['data' => ['expires_in' => 600, 'resend_in' => 30]]];

        $this->post(route('login.send'), ['mode' => 'tel', 'login' => '07 58 17 16 19'])->assertRedirect(route('login'));

        $this->assertCalled('POST auth/code', ['phone' => '0758171619']);
        $this->get(route('login'))->assertSee('Code envoyé à')->assertSee('0758171619')->assertSee('renvoi possible dans');
    }

    public function test_connexion_par_e_mail(): void
    {
        $this->api['POST auth/code'] = [200, ['data' => ['expires_in' => 600, 'resend_in' => 30]]];

        $this->post(route('login.send'), ['mode' => 'email', 'login' => ' contact@pharmacie.ci ']);

        $this->assertCalled('POST auth/code', ['email' => 'contact@pharmacie.ci']);
    }

    public function test_un_bon_code_ouvre_la_session_avec_le_jeton_de_l_api(): void
    {
        $this->api['POST auth/verify'] = [200, ['data' => ['token' => '1|abc', 'member' => $this->member()]]];
        $this->api['GET me'] = [200, ['data' => $this->member()]];

        $this->withSession(['otp' => ['mode' => 'tel', 'login' => '0758171619', 'resend_at' => 0]])
            ->post(route('login.verify'), ['code' => '123456'])
            ->assertRedirect(route('dashboard'));

        $this->assertCalled('POST auth/verify', ['phone' => '0758171619', 'code' => '123456', 'device' => 'web']);
        $this->assertSame('1|abc', decrypt(session('api_token')));
        $this->assertAuthenticated('officine');
    }

    public function test_un_mauvais_code_affiche_les_essais_restants(): void
    {
        $this->api['POST auth/verify'] = [422, ['error' => 'code_invalid', 'message' => 'Code incorrect.', 'attempts_left' => 2]];

        $this->withSession(['otp' => ['mode' => 'tel', 'login' => '0758171619', 'resend_at' => 0]])
            ->from(route('login'))
            ->post(route('login.verify'), ['code' => '000000'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['code' => 'Code incorrect. Essais restants : 2.']);
        $this->assertGuest('officine');
    }

    public function test_un_dossier_en_attente_mene_au_suivi(): void
    {
        $member = $this->member(status: 'pending');
        $this->api['POST auth/verify'] = [200, ['data' => ['token' => '1|abc', 'member' => $member]]];

        $this->withSession(['otp' => ['mode' => 'tel', 'login' => '0758171619', 'resend_at' => 0]])
            ->post(route('login.verify'), ['code' => '123456'])
            ->assertRedirect(route('signup.status'));
    }

    public function test_un_dossier_non_valide_n_ouvre_pas_les_ecrans(): void
    {
        $this->signIn(status: 'more');

        $this->get(route('requests.index'))->assertRedirect(route('signup.status'));
    }

    public function test_un_jeton_expire_ferme_la_session(): void
    {
        $this->signIn();
        $this->api['GET dashboard'] = [401, ['error' => 'unauthenticated', 'message' => 'Non connecté.']];

        $this->get('/')->assertRedirect(route('login'));
        $this->assertFalse(session()->has('api_token'));
    }

    public function test_un_acces_desactive_ferme_la_session_avec_le_motif(): void
    {
        $this->signIn();
        $this->api['GET dashboard'] = [403, ['error' => 'account_disabled', 'message' => 'Votre accès a été désactivé par le titulaire.']];

        $this->get('/')->assertRedirect(route('login'))->assertSessionHas('status', 'Votre accès a été désactivé par le titulaire.');
    }

    public function test_le_compte_est_relu_dans_l_api_a_chaque_page(): void
    {
        $this->api['GET me'] = [200, ['data' => $this->member('assistant', ['home'])]];

        $this->withSession(['api_token' => encrypt('jeton'), 'login_officine_'.sha1(SessionGuard::class) => 2])
            ->get(route('team.index'))->assertForbidden();
    }

    public function test_le_compte_est_garde_15_secondes(): void
    {
        $session = ['api_token' => encrypt('jeton'), 'login_officine_'.sha1(SessionGuard::class) => 1,
            'member' => ['at' => now()->timestamp - 5, 'data' => $this->member('assistant', ['home'])]];

        $this->withSession($session)->get(route('team.index'))->assertForbidden();

        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/pharmacy/me'));
    }

    public function test_un_droit_refuse_par_l_api_fait_relire_le_compte(): void
    {
        $this->signIn();
        $this->api['GET team'] = [403, ['error' => 'right_missing', 'message' => 'Le titulaire ne vous a pas donné ce droit.', 'right' => 'team']];

        $this->withSession(['member' => ['at' => now()->timestamp, 'data' => $this->member()]])->get(route('team.index'))->assertForbidden();

        $this->assertNull(session('member'));
    }

    public function test_un_compte_que_l_api_ne_reconnait_plus_est_deconnecte(): void
    {
        $this->api['GET me'] = [401, ['error' => 'unauthenticated', 'message' => 'Non connecté.']];

        $this->withSession(['api_token' => encrypt('jeton'), 'login_officine_'.sha1(SessionGuard::class) => 2])
            ->get('/')->assertRedirect(route('login'));
    }

    public function test_deconnexion(): void
    {
        $this->signIn();
        $this->api['POST auth/logout'] = [204, ''];

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertCalled('POST auth/logout');
    }

    public function test_deconnexion_meme_si_l_api_ne_repond_pas(): void
    {
        $this->signIn();
        $this->api['POST auth/logout'] = null;

        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_api_injoignable(): void
    {
        $this->signIn();
        $this->api['GET dashboard'] = null;

        $this->get('/')->assertStatus(503)->assertSee('momentanément indisponible');
    }
}
