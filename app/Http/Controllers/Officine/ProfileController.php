<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Onglets : Prises en charge · Horaires et services · Contacts et carte · Calendrier de garde. */
class ProfileController extends Controller
{
    public const TABS = ['agr' => 'Agréments', 'infos' => 'Horaires & services', 'contact' => 'Contacts & carte', 'garde' => 'Calendrier de garde'];

    /** Horaires saisis par groupe de jours, comme sur la maquette. */
    public const GROUPS = ['week' => ['Lundi – vendredi', ['lun', 'mar', 'mer', 'jeu', 'ven']], 'sam' => ['Samedi', ['sam']], 'dim' => ['Dimanche', ['dim']]];

    public const DAYS = ['lun' => 'Lundi', 'mar' => 'Mardi', 'mer' => 'Mercredi', 'jeu' => 'Jeudi', 'ven' => 'Vendredi', 'sam' => 'Samedi', 'dim' => 'Dimanche'];

    public function __construct(private ApiClient $api) {}

    public function edit(Request $request)
    {
        $tab = array_key_exists($request->get('tab'), self::TABS) ? $request->get('tab') : 'agr';
        $readonly = ! $request->user('officine')->can('agr');
        $month = preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', (string) $request->get('month')) ? $request->get('month') : now()->format('Y-m');

        return view('profile.edit', [
            'p' => $this->api->get('profile')['data'],
            'tab' => $tab,
            'readonly' => $readonly,
            'catalog' => $tab === 'agr' && ! $readonly ? $this->catalog() : [],
            'garde' => $tab === 'garde' ? $this->api->get('garde', ['month' => $month])['data'] : null,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->input('section') === 'infos' ? $this->hours($request) : $this->contacts($request);
        $this->api->patch('profile', $data);

        return back()->with('status', 'Profil mis à jour. Les patients voient déjà les changements.');
    }

    /** Organisme de la liste commune, sinon déclaré : il la rejoint aussitôt. */
    public function addOrganisme(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'type' => ['nullable', 'in:assurance,mutuelle,gestionnaire,bon'],
        ]);
        $name = Str::squish($data['name']);
        $known = collect($this->catalog())->first(fn ($o) => Str::lower($o['name']) === Str::lower($name) || ($o['sigle'] && Str::lower($o['sigle']) === Str::lower($name)));

        $known
            ? $this->api->put("profile/organismes/{$known['id']}")
            : $this->api->post('profile/organismes', ['name' => $name, 'type' => $data['type'] ?? 'assurance']);

        return back()->with('status', ($known['name'] ?? Str::upper($name)).' ajouté à vos prises en charge.');
    }

    public function removeOrganisme(int $organisme)
    {
        $this->api->delete("profile/organismes/{$organisme}");

        return back()->with('status', 'Prise en charge retirée.');
    }

    public function confirmOrganismes()
    {
        $this->api->post('profile/organismes/confirm');

        return back()->with('status', 'Prises en charge confirmées pour ce trimestre.');
    }

    /** La semaine entière est envoyée ; un groupe non ouvert vaut null pour chacun de ses jours. */
    private function hours(Request $request): array
    {
        $hours = [];
        foreach (self::GROUPS as $group => [, $days]) {
            $row = $request->input("hours.{$group}", []);
            foreach ($days as $day) {
                $hours[$day] = ($row['on'] ?? false) ? ['open' => $row['open'] ?? '', 'close' => $row['close'] ?? ''] : null;
            }
        }

        return ['hours' => $hours, 'services' => array_values((array) $request->input('services', []))];
    }

    private function contacts(Request $request): array
    {
        $data = $request->only('phone', 'mobile', 'email', 'address', 'landmark', 'lat', 'lng');
        foreach (['mobile', 'address', 'landmark'] as $optional) {
            $data[$optional] = ($data[$optional] ?? '') === '' ? null : $data[$optional];
        }
        if (($data['lat'] ?? '') === '' && ($data['lng'] ?? '') === '') {
            unset($data['lat'], $data['lng']);
        }

        return $data;
    }

    private function catalog(): array
    {
        return $this->api->get('/organismes')['data'];
    }
}
