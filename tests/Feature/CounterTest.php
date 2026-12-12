<?php

namespace Tests\Feature;

use Tests\TestCase;

class CounterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();
    }

    public function test_liste_des_requetes(): void
    {
        $this->api['GET requests'] = [200, $this->list([$this->request()], ['pending_count' => 1])];

        $this->get(route('requests.index'))->assertOk()->assertSee('Domicile · Yopougon')->assertSee('1.2 km')->assertSee('Nouveau');
    }

    public function test_reponse_a_une_liste_de_produits(): void
    {
        $this->api['GET requests/41'] = [200, ['data' => $this->request()]];
        $this->api['POST requests/41/answer'] = [200, ['data' => $this->request(['state' => 'answered'])]];

        $this->get(route('requests.show', 41))->assertOk()->assertSee('Amoxicilline 500 mg')->assertSee('Envoyer la réponse');
        $this->post(route('requests.respond', 41), ['lines' => [
            ['n' => 'Amoxicilline 500 mg', 'q' => '1', 'available' => '1', 'unit_price' => '3200'],
            ['n' => 'Paracétamol 1 g', 'q' => '2', 'equivalent' => 'Efferalgan 1 g'],
        ]])->assertRedirect(route('requests.index'));

        $this->assertCalled('POST requests/41/answer', ['lines' => [
            ['n' => 'Amoxicilline 500 mg', 'q' => 1, 'available' => true, 'unit_price' => 3200, 'equivalent' => null],
            ['n' => 'Paracétamol 1 g', 'q' => 2, 'available' => false, 'unit_price' => null, 'equivalent' => 'Efferalgan 1 g'],
        ]]);
    }

    public function test_reponse_a_une_ordonnance_les_lignes_vides_sont_ignorees(): void
    {
        $this->api['GET requests/41'] = [200, ['data' => $this->request(['mode' => 'ordonnance', 'products' => [], 'photo_url' => 'https://cdn.test/ordo.jpg'])]];
        $this->api['POST requests/41/answer'] = [200, ['data' => $this->request()]];

        $this->get(route('requests.show', 41))->assertOk()->assertSee('https://cdn.test/ordo.jpg')->assertSee('Produit 8');
        $this->post(route('requests.respond', 41), ['lines' => [['n' => ' Coartem 80/480 ', 'q' => '1', 'available' => '1', 'unit_price' => '4500'], ['n' => '', 'q' => '1', 'available' => '1']]]);

        $this->assertCalled('POST requests/41/answer', ['lines' => [['n' => 'Coartem 80/480', 'q' => 1, 'available' => true, 'unit_price' => 4500, 'equivalent' => null]]]);
    }

    public function test_rien_n_est_disponible(): void
    {
        $this->api['POST requests/41/answer'] = [200, ['data' => $this->request()]];

        $this->post(route('requests.respond', 41), ['none' => '1'])->assertRedirect(route('requests.index'));

        $this->assertCalled('POST requests/41/answer', ['lines' => []]);
    }

    public function test_une_requete_fermee_est_refusee_par_l_api(): void
    {
        $this->api['POST requests/41/ignore'] = [409, ['error' => 'request_closed', 'message' => 'Le délai de réponse est passé.']];

        $this->from(route('requests.show', 41))->post(route('requests.ignore', 41))
            ->assertRedirect(route('requests.show', 41))->assertSessionHasErrors(['api' => 'Le délai de réponse est passé.']);
    }

    public function test_requete_repondue(): void
    {
        $this->api['GET requests/41'] = [200, ['data' => $this->request(['state' => 'answered', 'handled_by' => 'Yao Serge', 'reservation' => ['id' => 9, 'status' => 'to_confirm', 'pickup_code' => 'R4K7PQ'],
            'response' => ['kind' => 'partial', 'lines' => [['n' => 'Amoxicilline 500 mg', 'q' => 1, 'available' => true, 'unit_price' => 3200, 'equivalent' => null]], 'total' => 3200, 'answer_seconds' => 80, 'answered_at' => now()->toIso8601String()]])]];

        $this->get(route('requests.show', 41))->assertOk()->assertSee('Partiellement disponible')->assertSee('3 200 F')->assertSee('par Yao Serge')->assertSee('R4K7PQ')->assertDontSee('Envoyer la réponse');
    }

    public function test_le_code_libre_du_comptoir_reste_affiche(): void
    {
        $this->api['GET codes'] = [200, $this->list([$this->code('K7P2QX', 'comptoir', 'unused'), $this->code('ZZ99AA', 'comptoir', 'used')])];

        $this->get(route('codes.create'))->assertOk()->assertSee('K7P2QX')->assertSee('Utilisé');
    }

    public function test_sans_code_libre_un_nouveau_code_est_cree(): void
    {
        $this->api['GET codes'] = [200, $this->list([$this->code('ZZ99AA', 'notification', 'unused')])];
        $this->api['POST codes'] = [201, ['data' => $this->code('NEW123', 'comptoir', 'unused')]];

        $this->get(route('codes.create'))->assertOk()->assertSee('NEW123');
        $this->assertCalled('POST codes');
    }

    public function test_envoi_d_un_code_dans_l_application_du_patient(): void
    {
        $this->api['GET codes'] = [200, $this->list([$this->code('K7P2QX', 'comptoir', 'unused')])];
        $this->api['POST codes/lookup'] = [200, ['data' => ['id' => 'RP-48213', 'name' => 'Aminata K.', 'phone' => '07 •• •• •• 56']]];
        $this->api['POST codes/send'] = [201, ['data' => $this->code('SND456', 'notification', 'unused')]];

        $this->from(route('codes.create'))->post(route('codes.lookup'), ['client' => '0708123456'])->assertRedirect(route('codes.create'));
        $this->assertCalled('POST codes/lookup', ['client' => '0708123456']);
        $this->get(route('codes.create'))->assertSee('Aminata K.')->assertSee('RP-48213');

        $this->post(route('codes.notify'), ['client' => 'RP-48213'])->assertRedirect(route('codes.create'))->assertSessionHas('status', "Code SND456 envoyé dans l'application du patient.");
        $this->assertCalled('POST codes/send', ['client' => 'RP-48213']);
    }

    public function test_patient_introuvable(): void
    {
        $this->api['POST codes/lookup'] = [404, ['error' => 'client_not_found', 'message' => 'Aucun compte pour ce numéro.']];

        $this->from(route('codes.create'))->post(route('codes.lookup'), ['client' => '0700000000'])->assertSessionHasErrors(['api' => 'Aucun compte pour ce numéro.']);
    }

    public function test_mises_de_cote(): void
    {
        $this->api['GET reservations'] = [200, $this->list([$this->reservation()], ['counts' => ['to_confirm' => 1, 'to_pickup' => 0, 'picked' => 4, 'expired' => 2], 'enabled' => false])];

        $this->get(route('reservations.index'))->assertOk()->assertSee('R4K7PQ')->assertSee('07 •• •• •• 56')->assertSee('6 400 F')->assertSee('suspendues');
    }

    public function test_confirmer_et_refuser(): void
    {
        $this->api['POST reservations/9/confirm'] = [200, ['data' => $this->reservation(['status' => 'to_pickup'])]];
        $this->api['POST reservations/9/refuse'] = [200, ['data' => $this->reservation(['status' => 'refused'])]];

        $this->from(route('reservations.show', 9))->post(route('reservations.confirm', 9))->assertRedirect(route('reservations.show', 9));
        $this->post(route('reservations.refuse', 9), ['reason' => 'Rupture de stock'])->assertRedirect(route('reservations.index'));

        $this->assertCalled('POST reservations/9/confirm');
        $this->assertCalled('POST reservations/9/refuse', ['reason' => 'Rupture de stock']);
    }

    public function test_retrait_au_comptoir_en_deux_etapes(): void
    {
        $this->api['POST reservations/lookup'] = [200, ['data' => $this->reservation(['status' => 'to_pickup'])]];
        $this->api['GET reservations/9'] = [200, ['data' => $this->reservation(['status' => 'to_pickup'])]];
        $this->api['POST reservations/pickup'] = [200, ['data' => $this->reservation(['status' => 'picked'])]];

        $this->post(route('reservations.lookup'), ['code' => 'r4k 7pq'])->assertRedirect(route('reservations.show', 9));
        $this->assertCalled('POST reservations/lookup', ['code' => 'r4k 7pq']);
        $this->get(route('reservations.show', 9))->assertOk()->assertSee('Remise des produits')->assertSee('Orange Money');

        $this->post(route('reservations.pickup'), ['code' => 'R4K7PQ', 'counter_payment' => 'wave', 'prescription_checked' => '1'])->assertRedirect(route('reservations.show', 9));
        $this->assertCalled('POST reservations/pickup', ['prescription_checked' => true, 'code' => 'R4K7PQ', 'counter_payment' => 'wave']);
    }

    public function test_pas_de_retrait_sans_verifier_l_ordonnance(): void
    {
        $this->post(route('reservations.pickup'), ['code' => 'R4K7PQ', 'counter_payment' => 'wave'])->assertSessionHasErrors(['prescription_checked' => "Vérifiez l'ordonnance originale avant la remise."]);
    }

    public function test_une_mise_de_cote_refusee_ne_peut_pas_etre_retiree(): void
    {
        $this->api['POST reservations/pickup'] = [409, ['error' => 'reservation_refused', 'message' => 'Cette mise de côté a été refusée.']];

        $this->from(route('reservations.index'))->post(route('reservations.pickup'), ['code' => 'R4K7PQ', 'counter_payment' => 'wave', 'prescription_checked' => '1'])
            ->assertSessionHasErrors(['api' => 'Cette mise de côté a été refusée.']);
    }

    public function test_code_de_retrait_inconnu(): void
    {
        $this->api['POST reservations/lookup'] = [404, ['error' => 'pickup_code_unknown', 'message' => 'Code de retrait inconnu.']];

        $this->from(route('reservations.index'))->post(route('reservations.lookup'), ['code' => 'XXX'])
            ->assertRedirect(route('reservations.index'))->assertSessionHasErrors(['api' => 'Code de retrait inconnu.']);
    }

    private function request(array $data = []): array
    {
        return $data + [
            'id' => 41, 'code' => 'K7P2QX', 'state' => 'new', 'mode' => 'liste', 'products' => [['n' => 'Amoxicilline 500 mg', 'q' => 1], ['n' => 'Paracétamol 1 g', 'q' => 2]],
            'photo_url' => null, 'zone' => 'Domicile · Yopougon', 'distance_km' => 1.2, 'coverage' => null,
            'received_at' => now()->toIso8601String(), 'closes_at' => now()->addMinutes(25)->toIso8601String(),
            'search_status' => 'diffusing', 'reservation' => null, 'handled_by' => null, 'response' => null,
        ];
    }

    private function code(string $code, string $channel, string $state): array
    {
        return ['code' => $code, 'channel' => $channel, 'issued_by' => 'Awa Koné', 'issued_at' => now()->toIso8601String(), 'expires_at' => now()->addDay()->toIso8601String(), 'state' => $state];
    }

    private function reservation(array $data = []): array
    {
        return $data + [
            'id' => 9, 'status' => 'to_confirm', 'pickup_code' => 'R4K7PQ', 'patient' => '07 •• •• •• 56',
            'items' => [['n' => 'Amoxicilline 500 mg', 'q' => 2, 'unit_price' => 3200]], 'total_counter' => 6400, 'fee' => 100, 'fee_pharmacy' => 30, 'refunded' => false,
            'created_at' => now()->toIso8601String(), 'expires_at' => now()->addHours(4)->toIso8601String(), 'confirmed_at' => null, 'refused_at' => null, 'refusal_reason' => null, 'pickup' => null,
            'request' => ['id' => 41, 'code' => 'K7P2QX', 'mode' => 'liste', 'received_at' => now()->toIso8601String(), 'distance_km' => 1.2, 'coverage' => null],
            'review' => null,
        ];
    }
}
