<?php

namespace Tests\Feature;

use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_le_tableau_de_bord_montre_les_chiffres_du_jour(): void
    {
        $this->signIn();
        $this->api['GET dashboard'] = [200, ['data' => $this->dashboard([
            'today' => ['codes' => 7, 'requests' => 12, 'answer_seconds' => 95],
            'requests' => 3,
            'box' => ['fill_percent' => 88, 'alert' => true],
        ])]];
        $this->api['GET requests'] = [200, $this->list([$this->request()], ['pending_count' => 3])];
        $this->api['GET reservations'] = [200, $this->list([], ['counts' => [], 'enabled' => true])];

        $this->get('/')->assertOk()
            ->assertSee('1 min 35')->assertSee('Requêtes en attente')->assertSee('<span class="count-o">3</span>', false)
            ->assertSee('Amoxicilline 500 mg')
            ->assertSee('<span class="nav-badge">3</span>', false);
    }

    public function test_sans_le_droit_tableau_de_bord_le_membre_arrive_sur_son_premier_ecran(): void
    {
        $this->signIn('assistant', ['codes', 'retrait']);

        $this->get('/')->assertRedirect(route('codes.create'));
    }

    public function test_un_droit_absent_est_refuse(): void
    {
        $this->signIn('assistant', ['home']);

        $this->get(route('team.index'))->assertForbidden();
    }

    public function test_le_menu_montre_les_ecrans_non_accordes_comme_verrouilles(): void
    {
        $this->signIn('assistant', ['home', 'reply']);
        $this->api['GET requests'] = [200, $this->list([], ['pending_count' => 0])];

        $this->get(route('requests.index'))->assertOk()->assertSee('Yao Serge')->assertSee('Assistant')->assertSee('nav-item locked', false)->assertSee('Remise de codes 🔒');
    }

    public function test_disponibilite(): void
    {
        $this->signIn();
        $this->api['PUT availability'] = [200, ['data' => ['available' => false]]];

        $this->from('/')->post(route('availability'))->assertRedirect('/')->assertSessionHas('status');

        $this->assertCalled('PUT availability', ['available' => false]);
    }

    private function request(): array
    {
        return [
            'id' => 41, 'code' => 'K7P2QX', 'state' => 'new', 'mode' => 'liste', 'products' => [['n' => 'Amoxicilline 500 mg', 'q' => 1]],
            'photo_url' => null, 'zone' => 'Domicile · Yopougon', 'distance_km' => 1.2, 'coverage' => null,
            'received_at' => now()->toIso8601String(), 'closes_at' => now()->addMinutes(25)->toIso8601String(),
            'search_status' => 'diffusing', 'reservation' => null, 'handled_by' => null, 'response' => null,
        ];
    }
}
