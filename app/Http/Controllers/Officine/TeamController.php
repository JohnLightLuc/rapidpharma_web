<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Équipe : chaque membre se connecte avec son numéro, sur le web et le mobile. Seul le titulaire la modifie. */
class TeamController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index()
    {
        $team = $this->api->get('team');

        return view('team.index', ['members' => $team['data'], 'rights' => $team['rights'], 'jobTitles' => $team['job_titles'] ?? []]);
    }

    public function store(Request $request)
    {
        $member = $this->api->post('team', $this->data($request))['data'];

        return back()->with('status', $member['name'].' peut se connecter sur le web et l\'application mobile avec son numéro.');
    }

    public function update(Request $request, int $member)
    {
        $this->api->patch("team/{$member}", $this->data($request) + ['active' => $request->boolean('active')]);

        return back()->with('status', 'Membre mis à jour. Les changements s\'appliquent tout de suite, sur le web et le mobile.');
    }

    public function destroy(int $member)
    {
        $this->api->delete("team/{$member}");

        return back()->with('status', 'Membre supprimé de l\'équipe. Son historique d\'actions reste conservé.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:190'],
            'job_title' => ['nullable', 'string', 'max:60'],
            'rights' => ['array'],
            'rights.*' => ['string'],
        ]);

        return ['phone' => preg_replace('/\D/', '', $data['phone']), 'email' => $data['email'] ?? null, 'rights' => array_values($data['rights'] ?? [])] + $data;
    }
}
