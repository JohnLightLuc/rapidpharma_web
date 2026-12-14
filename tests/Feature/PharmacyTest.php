<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PharmacyTest extends TestCase
{
    public function test_discussion_lue_et_reponse(): void
    {
        $this->signIn();
        $this->api['GET conversations/5'] = [200, ['data' => $this->conversation()]];
        $this->api['GET conversations'] = [200, $this->list([$this->conversation(['unread' => 2, 'last_message' => ['id' => 2, 'from' => 'client', 'author' => null, 'body' => 'Bonjour docteur', 'attachment_kind' => null, 'attachment_url' => null, 'read' => false, 'sent_at' => now()->toIso8601String()]])], ['unread_count' => 2])];
        $this->api['POST conversations/5/messages'] = [200, ['data' => $this->conversation()]];

        $this->get(route('conversations.show', 5))->assertOk()->assertSee('Patient · 07 •• •• 56')->assertSee('Puis-je prendre du paracétamol ?')->assertSee('Bonjour docteur')->assertSee('Clôturer');
        $this->get(route('conversations.index'))->assertRedirect(route('conversations.show', 5));
        $this->post(route('conversations.send', 5), ['body' => 'Oui, 1 g toutes les 6 heures.'])->assertRedirect(route('conversations.show', 5));

        $this->assertCalled('POST conversations/5/messages', ['body' => 'Oui, 1 g toutes les 6 heures.']);
    }

    public function test_photo_dans_une_discussion(): void
    {
        $this->signIn();
        $this->api['POST conversations/5/messages'] = [200, ['data' => $this->conversation()]];

        $this->post(route('conversations.send', 5), ['photo' => UploadedFile::fake()->image('boite.jpg'), 'kind' => 'photo']);

        Http::assertSent(fn (Request $request) => $request->isMultipart() && collect($request->data())->pluck('name')->sort()->values()->all() === ['kind', 'photo']);
    }

    public function test_cloture_et_reouverture(): void
    {
        $this->signIn();
        $this->api['POST conversations/5/close'] = [200, ['data' => $this->conversation(['status' => 'closed'])]];
        $this->api['POST conversations/5/reopen'] = [200, ['data' => $this->conversation()]];

        $this->post(route('conversations.close', 5))->assertRedirect(route('conversations.show', 5));
        $this->post(route('conversations.reopen', 5))->assertRedirect(route('conversations.show', 5));
        $this->assertCalled('POST conversations/5/close');
        $this->assertCalled('POST conversations/5/reopen');
    }

    public function test_conseils(): void
    {
        $this->signIn();
        $this->api['GET articles'] = [200, ['data' => [$this->article()], 'totals' => ['views' => 120, 'conversations' => 3, 'likes' => 18], 'themes' => ['Paludisme', 'Prévention']]];

        $this->get(route('articles.index'))->assertOk()->assertSee('Se protéger du paludisme')->assertSee('120')->assertSee('Pharmacie Les Flamboyants')->assertDontSee('data-back', false);
        $this->get(route('articles.create'))->assertOk()->assertSee('data-back', false)->assertSee('value="Paludisme"', false);
    }

    public function test_nouveau_conseil_avec_image_envoye_en_relecture(): void
    {
        $this->signIn();
        $this->api['POST articles'] = [201, ['data' => $this->article()]];
        $this->api['POST articles/3/cover'] = [200, ['data' => $this->article()]];
        $this->api['POST articles/3/submit'] = [200, ['data' => $this->article(['status' => 'review'])]];

        $this->post(route('articles.store'), ['type' => 'conseil', 'theme' => 'Paludisme', 'title' => 'Se protéger du paludisme', 'body' => 'Dormez sous moustiquaire imprégnée.', 'cover' => UploadedFile::fake()->image('cover.jpg'), 'action' => 'submit'])
            ->assertRedirect(route('articles.index'))->assertSessionHas('status', 'Conseil envoyé en relecture à RapidPharma.');

        $this->assertCalled('POST articles', ['type' => 'conseil', 'theme' => 'Paludisme', 'title' => 'Se protéger du paludisme', 'body' => 'Dormez sous moustiquaire imprégnée.']);
        $this->assertCalled('POST articles/3/submit');
    }

    public function test_un_brouillon_incomplet_reste_enregistre_et_s_ouvre_en_modification(): void
    {
        $this->signIn();
        $this->api['POST articles'] = [201, ['data' => $this->article()]];
        $this->api['POST articles/3/submit'] = [422, ['error' => 'article_incomplete', 'message' => "Ajoutez une image, un thème et un texte d'au moins 20 caractères.", 'missing' => ['photo']]];

        $this->post(route('articles.store'), ['type' => 'astuce', 'title' => 'Sans image', 'action' => 'submit'])
            ->assertRedirect(route('articles.edit', 3))
            ->assertSessionHas('status', 'Brouillon enregistré.')
            ->assertSessionHasErrors(['api' => "Ajoutez une image, un thème et un texte d'au moins 20 caractères."]);
    }

    public function test_un_conseil_publie_modifie_repart_en_relecture_sans_second_envoi(): void
    {
        $this->signIn();
        $this->api['PUT articles/3'] = [200, ['data' => $this->article(['status' => 'review'])]];

        $this->put(route('articles.update', 3), ['type' => 'conseil', 'title' => 'Titre corrigé', 'action' => 'submit'])->assertSessionHas('status', 'Conseil envoyé en relecture à RapidPharma.');

        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/submit'));
    }

    public function test_activite(): void
    {
        $this->signIn();
        $this->api['GET activity'] = [200, ['data' => [
            'period' => 'month', 'from' => now()->subDays(29)->toIso8601String(), 'to' => now()->toIso8601String(),
            'figures' => ['codes' => 40, 'requests' => 52, 'responses' => 48, 'responses_all' => 30, 'response_rate' => 92, 'answer_seconds' => 130, 'reservations' => 11, 'pickups' => 9, 'fees' => 330],
            'changes' => ['codes' => 10, 'requests' => -5, 'responses' => null, 'responses_all' => null, 'response_rate' => 2, 'answer_seconds' => -20, 'reservations' => null, 'pickups' => null, 'fees' => 50],
            'chart' => [
                ['label' => '2026-11-12', 'from' => '2026-11-12', 'value' => 3, 'answered' => 3, 'all' => 2, 'partial' => 1, 'none' => 0, 'answer_seconds' => 70, 'codes' => 4],
                ['label' => '2026-11-13', 'from' => '2026-11-13', 'value' => 0, 'answered' => 0, 'all' => 0, 'partial' => 0, 'none' => 0, 'answer_seconds' => null, 'codes' => 0],
            ],
            'members' => [['id' => 2, 'name' => 'Yao Serge', 'role' => 'assistant', 'job_title' => 'Préparateur', 'active' => true, 'codes' => 12, 'responses' => 20, 'answer_seconds' => 80, 'pickups' => 3, 'messages' => 1, 'articles' => 0, 'last_action_at' => now()->toIso8601String()]],
        ]]];
        $this->api['GET activity/journal'] = [200, ['data' => [['id' => 51, 'action' => 'Code remis au comptoir', 'category' => 'codes', 'target' => 'K7P 42Q', 'details' => 'K7P 42Q · au comptoir', 'device' => 'web', 'member' => ['id' => 2, 'name' => 'Yao Serge'], 'at' => now()->toIso8601String()]],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1], 'filters' => ['codes' => 'Codes', 'reponses' => 'Réponses']]];

        $this->get(route('activity.index', ['period' => 'month']))->assertOk()->assertSee('<b>52</b>', false)->assertSee('2 min 10')->assertSee('Préparateur')->assertSee('K7P 42Q · au comptoir');
        $this->assertCalled('GET activity');
        $this->assertCalled('GET activity/journal');
    }

    public function test_box(): void
    {
        $this->signIn();
        $this->api['GET box'] = [200, ['data' => [
            'code' => 'BX-A1B2', 'status' => 'active', 'qr' => 'rapidpharma:box:BX-A1B2', 'capacity' => 40, 'fill' => 36, 'fill_percent' => 90, 'to_empty' => true, 'deposits_count' => 12, 'photo_url' => null,
            'description' => "À droite de l'entrée", 'installed_at' => now()->subMonth()->toIso8601String(), 'last_collected_at' => null,
            'pharmacy' => ['code' => 'OFF-0102', 'name' => 'Pharmacie Les Flamboyants', 'status' => 'active', 'ville' => 'Abidjan', 'commune' => 'Yopougon', 'quartier' => 'Niangon', 'address' => null, 'landmark' => null, 'lat' => 5.3, 'lng' => -4.0],
        ]]];
        $this->api['GET box/deposits'] = [200, $this->list([['id' => 1, 'patient' => '07 •• •• •• 56', 'deposited_at' => now()->toIso8601String(), 'items' => [['product' => 'Doliprane', 'quantity' => 2, 'state' => 'expired', 'expires_on' => null]]]])];
        $this->api['GET box/collections'] = [200, $this->list([])];
        $this->api['POST box/collect'] = [200, ['data' => []]];

        $this->get(route('box.show'))->assertOk()->assertSee('BX-A1B2')->assertSee('90')->assertSee('Doliprane · 2')->assertSee('<svg', false);
        $this->from(route('box.show'))->post(route('box.collect'))->assertRedirect(route('box.show'));
        $this->assertCalled('POST box/collect');
    }

    public function test_pas_de_box(): void
    {
        $this->signIn();
        $this->api['GET box'] = [200, ['data' => null]];

        $this->get(route('box.show'))->assertOk()->assertSee('pas encore de box', false);
    }

    public function test_equipe_le_titulaire_gere_les_membres(): void
    {
        $this->signIn();
        $this->api['GET team'] = [200, $this->team()];
        $this->api['POST team'] = [201, ['data' => ['name' => 'Koffi Jean']]];
        $this->api['PUT team/2'] = null;
        $this->api['PATCH team/2'] = [200, ['data' => []]];
        $this->api['DELETE team/2'] = [204, ''];

        $this->get(route('team.index'))->assertOk()->assertSee('Ajouter un assistant')->assertSee('Supprimer Yao Serge');
        $this->post(route('team.store'), ['name' => 'Koffi Jean', 'phone' => '05 44 12 09 87', 'rights' => ['home', 'reply']]);
        $this->assertCalled('POST team', ['phone' => '0544120987', 'email' => null, 'rights' => ['home', 'reply'], 'name' => 'Koffi Jean']);

        $this->put(route('team.update', 2), ['name' => 'Yao Serge', 'phone' => '0544120987']);
        $this->assertCalled('PATCH team/2', ['phone' => '0544120987', 'email' => null, 'rights' => [], 'name' => 'Yao Serge', 'active' => false]);

        $this->delete(route('team.destroy', 2));
        $this->assertCalled('DELETE team/2');
    }

    public function test_equipe_en_lecture_pour_un_assistant(): void
    {
        $this->signIn('assistant', ['home', 'team']);
        $this->api['GET team'] = [200, $this->team()];

        $this->get(route('team.index'))->assertOk()->assertSee('Seul le titulaire')->assertDontSee('Ajouter un assistant');
        $this->post(route('team.store'), ['name' => 'X', 'phone' => '0500000000'])->assertForbidden();
    }

    public function test_profil_horaires_et_services(): void
    {
        $this->signIn();
        $this->api['GET profile'] = [200, ['data' => $this->profile()]];
        $this->api['PATCH profile'] = [200, ['data' => $this->profile()]];

        $this->get(route('profile.edit', ['tab' => 'infos']))->assertOk()->assertSee('Tension artérielle')->assertSee('07:30');
        $this->put(route('profile.update'), ['section' => 'infos', 'services' => ['tension'], 'hours' => [
            'week' => ['on' => '1', 'open' => '07:30', 'close' => '20:00'], 'sam' => ['on' => '1', 'open' => '07:30', 'close' => '20:00'], 'dim' => ['open' => '08:00', 'close' => '12:00'],
        ]]);

        $this->assertCalled('PATCH profile', ['hours' => array_fill_keys(['lun', 'mar', 'mer', 'jeu', 'ven', 'sam'], ['open' => '07:30', 'close' => '20:00']) + ['dim' => null], 'services' => ['tension']]);
    }

    public function test_profil_contacts(): void
    {
        $this->signIn();
        $this->api['PATCH profile'] = [200, ['data' => $this->profile()]];

        $this->put(route('profile.update'), ['section' => 'contact', 'phone' => '2722445566', 'mobile' => '', 'email' => 'lac@pharmacie.ci', 'address' => 'Rue 12', 'landmark' => '', 'lat' => '', 'lng' => '']);

        $this->assertCalled('PATCH profile', ['phone' => '2722445566', 'mobile' => null, 'email' => 'lac@pharmacie.ci', 'address' => 'Rue 12', 'landmark' => null]);
    }

    public function test_prise_en_charge_connue_ou_nouvelle(): void
    {
        $this->signIn();
        $this->api['GET profile'] = [200, ['data' => $this->profile()]];
        $this->api['GET /organismes'] = [200, ['data' => [['id' => 7, 'name' => 'MUGEFCI', 'sigle' => null, 'type' => 'mutuelle', 'is_new' => false]]]];
        $this->api['PUT profile/organismes/7'] = [200, ['data' => $this->profile()]];
        $this->api['POST profile/organismes'] = [201, ['data' => $this->profile()]];

        $this->get(route('profile.edit'))->assertOk()->assertSee('"name":"MUGEFCI"', false)->assertSee('Confirmez vos agréments')->assertSee('NOUVEAU');
        $this->post(route('profile.organismes.add'), ['name' => 'mugefci']);
        $this->assertCalled('PUT profile/organismes/7');
        $this->post(route('profile.organismes.add'), ['name' => 'Assur Plus', 'type' => 'assurance']);
        $this->assertCalled('POST profile/organismes', ['name' => 'Assur Plus', 'type' => 'assurance']);
    }

    public function test_profil_en_lecture_seule_sans_le_droit(): void
    {
        $this->signIn('assistant', ['home']);
        $this->api['GET profile'] = [200, ['data' => $this->profile()]];

        $this->get(route('profile.edit'))->assertOk()->assertSee('Lecture seule')->assertDontSee('Rechercher ou ajouter');
        $this->put(route('profile.update'), ['section' => 'contact'])->assertForbidden();
    }

    public function test_calendrier_de_garde(): void
    {
        $this->signIn('assistant', ['home']);
        $this->api['GET profile'] = [200, ['data' => $this->profile()]];
        $this->api['GET garde'] = [200, ['data' => ['month' => '2026-12', 'published_at' => now()->toIso8601String(), 'current' => null,
            'next' => ['starts_at' => '2026-12-19T19:00:00+00:00', 'ends_at' => '2026-12-26T08:00:00+00:00'],
            'shifts' => [['starts_at' => '2026-12-19T19:00:00+00:00', 'ends_at' => '2026-12-26T08:00:00+00:00']]]]];

        $this->get(route('profile.edit', ['tab' => 'garde', 'month' => '2026-12']))->assertOk()->assertSee('Du 19 déc. au 26 déc.')->assertSee('d g gs', false)->assertSee('tab=garde&amp;month=2027-01', false);
    }

    private function conversation(array $data = []): array
    {
        return $data + [
            'id' => 5, 'topic' => "Prise d'un médicament", 'product' => null, 'article_id' => null, 'status' => 'open', 'with' => ['name' => '07 •• •• •• 56'], 'unread' => 0,
            'messages' => [['id' => 1, 'from' => 'client', 'author' => null, 'body' => 'Puis-je prendre du paracétamol ?', 'attachment_kind' => null, 'attachment_url' => null, 'read' => true, 'sent_at' => now()->toIso8601String()]],
            'closed_at' => null, 'last_message_at' => now()->toIso8601String(),
        ];
    }

    private function article(array $data = []): array
    {
        return $data + ['id' => 3, 'type' => 'conseil', 'theme' => 'Paludisme', 'title' => 'Se protéger du paludisme', 'body' => '', 'author' => 'Awa Koné', 'shares' => 0, 'minutes' => 1, 'pharmacy' => ['code' => 'OFF-0102', 'name' => 'Pharmacie Les Flamboyants'],
            'cover_url' => null, 'likes' => 18, 'published_at' => null, 'status' => 'draft', 'views' => 120, 'reports' => 0, 'conversations' => 3, 'updated_at' => now()->toIso8601String()];
    }

    private function team(): array
    {
        return [
            'data' => [
                ['id' => 1, 'name' => 'Awa Koné', 'phone' => '0758171619', 'email' => null, 'role' => 'titulaire', 'job_title' => null, 'rights' => array_keys(config('rights')), 'active' => true, 'last_login_at' => null, 'last_device' => null],
                ['id' => 2, 'name' => 'Yao Serge', 'phone' => '0544120987', 'email' => null, 'role' => 'assistant', 'job_title' => 'Préparateur', 'rights' => ['home'], 'active' => true, 'last_login_at' => now()->toIso8601String(), 'last_device' => 'mobile'],
            ],
            'rights' => collect(config('rights'))->map(fn ($r, $k) => ['key' => $k, 'label' => $r[0]])->values()->all(),
        ];
    }

    private function profile(): array
    {
        return [
            'code' => 'OFF-0102', 'name' => 'Pharmacie Les Flamboyants', 'status' => 'active', 'available' => true, 'ville' => 'Abidjan', 'commune' => 'Yopougon', 'quartier' => 'Niangon',
            'address' => null, 'landmark' => null, 'lat' => 5.3, 'lng' => -4.0, 'phone' => '2722445566', 'mobile' => null, 'email' => 'contact@flamboyants.ci',
            'hours' => array_fill_keys(['lun', 'mar', 'mer', 'jeu', 'ven', 'sam'], ['open' => '07:30', 'close' => '20:00']) + ['dim' => null],
            'services' => [['key' => 'tension', 'label' => 'Tension artérielle', 'active' => true], ['key' => 'glycemie', 'label' => 'Glycémie', 'active' => false]],
            'organismes' => [['id' => 9, 'name' => 'ASCOMA', 'sigle' => null, 'type' => 'assurance', 'is_new' => true]],
            'organismes_updated_at' => null, 'organismes_updated_by' => null, 'organismes_to_confirm' => true,
        ];
    }
}
