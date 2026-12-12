<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Écran « Remise d'un code » : code en grand, ou envoi dans l'application du patient. */
class CodeController extends Controller
{
    public function __construct(private ApiClient $api) {}

    /** Le dernier code du comptoir encore libre reste affiché ; sinon un nouveau code est créé. */
    public function create(Request $request)
    {
        $list = $this->api->get('codes', ['page' => max(1, (int) $request->get('page', 1))]);
        $current = collect($list['data'])->first(fn ($code) => $code['channel'] === 'comptoir' && $code['state'] === 'unused');
        if (! $current && $list['meta']['current_page'] === 1) {
            $current = $this->api->post('codes')['data'];
            array_unshift($list['data'], $current);
        }

        return view('codes.create', ['code' => $current, 'history' => $list['data'], 'meta' => $list['meta'], 'found' => session('found')]);
    }

    /** « Code remis · nouveau code ». */
    public function store()
    {
        $code = $this->api->post('codes')['data'];

        return redirect()->route('codes.create')->with('status', 'Code '.$code['code'].' prêt à remettre.');
    }

    /** Étape 1 de l'envoi : le patient, par son numéro ou son identifiant RapidPharma. */
    public function lookup(Request $request)
    {
        $client = $this->client($request);
        $found = $this->api->post('codes/lookup', ['client' => $client])['data'];

        return back()->withInput()->with('found', $found);
    }

    /** Étape 2 : le code part dans l'application du patient. */
    public function notify(Request $request)
    {
        $code = $this->api->post('codes/send', ['client' => $this->client($request)])['data'];

        return redirect()->route('codes.create')->with('status', 'Code '.$code['code'].' envoyé dans l\'application du patient.');
    }

    private function client(Request $request): string
    {
        return trim($request->validate(['client' => ['required', 'string', 'max:30']])['client']);
    }
}
