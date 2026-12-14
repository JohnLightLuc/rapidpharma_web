<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Écran « Remise d'un code » : un code proposé (rien n'est réservé tant qu'il n'est pas remis),
 * remis au comptoir ou envoyé dans l'application du patient.
 */
class CodeController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function create(Request $request)
    {
        // Le code proposé reste le même d'une page à l'autre, jusqu'à sa remise ou « Nouveau code ».
        $draft = session('code_draft') ?? tap($this->api->get('codes/draft')['data']['code'], fn ($code) => session(['code_draft' => $code]));
        $list = $this->api->get('codes', ['page' => max(1, (int) $request->get('page', 1))]);

        return view('codes.create', [
            'draft' => $draft, 'history' => $list['data'], 'meta' => $list['meta'],
            'mode' => $request->get('mode') === 'notif' ? 'notif' : 'comptoir',
            'by' => $request->get('by') === 'id' ? 'id' : 'tel',
            'found' => session('found'), 'notFound' => session('not_found'), 'last' => session('last_code'),
        ]);
    }

    /** « Nouveau code » : un autre code proposé. */
    public function fresh()
    {
        session()->forget('code_draft');

        return redirect()->route('codes.create', request()->only('mode', 'by'));
    }

    /** « Code remis au patient » : le code affiché est attribué (un autre s'il a été pris entre-temps). */
    public function store()
    {
        $code = $this->api->post('codes', ['code' => session('code_draft')])['data'];

        return $this->remitted($code, 'comptoir');
    }

    /** Notification, étape 1 : le patient, par son numéro ou son identifiant RapidPharma. */
    public function lookup(Request $request)
    {
        $client = $this->client($request);
        try {
            $found = $this->api->post('codes/lookup', ['client' => $client])['data'];
        } catch (ApiException $e) {
            if ($e->error !== 'client_not_found') {
                throw $e;
            }

            return back()->withInput()->with('not_found', $e->getMessage());
        }

        return back()->withInput()->with('found', $found);
    }

    /** Notification, étape 2 : le code part dans l'application du patient. */
    public function notify(Request $request)
    {
        $code = $this->api->post('codes/send', ['client' => $this->client($request), 'code' => session('code_draft')])['data'];

        return $this->remitted($code, 'notification', ['mode' => 'notif']);
    }

    private function remitted(array $code, string $via, array $query = [])
    {
        session()->forget('code_draft');

        return redirect()->route('codes.create', $query)->with('last_code', $code + ['via' => $via]);
    }

    private function client(Request $request): string
    {
        return trim($request->validate(['client' => ['required', 'string', 'max:30']])['client']);
    }
}
