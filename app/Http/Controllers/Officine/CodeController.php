<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\SearchCode;
use App\Services\Activity;
use App\Services\SearchCodeService;
use Illuminate\Http\Request;

class CodeController extends Controller
{
    public function __construct(private SearchCodeService $codes) {}

    /** Écran « Remise d'un code » : code en grand + envoi par notification. */
    public function create()
    {
        $p = auth('officine')->user()->pharmacy;
        $current = SearchCode::where('pharmacy_id', $p->id)->where('channel', 'comptoir')->whereNull('used_at')->where('expires_at', '>', now())->latest('issued_at')->first()
            ?? $this->codes->generate($p);

        return view('codes.create', [
            'code' => $current,
            'history' => SearchCode::with('pharmacy')->where('pharmacy_id', $p->id)->latest('issued_at')->limit(15)->get(),
            'found' => session('found'),
        ]);
    }

    /** « Nouveau code » : le code affiché est considéré comme remis, un nouveau est généré. */
    public function store()
    {
        $c = $this->codes->generate(auth('officine')->user()->pharmacy);
        Activity::log('Code remis au comptoir', $c->code);

        return redirect()->route('codes.create')->with('status', 'Code '.$c->code.' prêt à remettre.');
    }

    /** Étape 1 de l'envoi par notification : recherche du client par téléphone ou ID RapidPharma. */
    public function lookup(Request $request)
    {
        $q = $request->validate(['client' => ['required', 'string', 'max:30']])['client'];
        $c = $this->codes->findClient($q);
        if (! $c) {
            return back()->withInput()->withErrors(['client' => 'Aucun compte RapidPharma ne correspond à ce numéro ou cet ID.']);
        }

        return back()->withInput()->with('found', ['id' => $c->id, 'name' => $c->prenoms.' '.mb_substr($c->nom, 0, 1).'.', 'public_id' => $c->public_id, 'phone' => '•• •• '.substr($c->phone, -2)]);
    }

    /** Étape 2 : confirmation et envoi du code dans l'application du client. */
    public function notify(Request $request)
    {
        $client = \App\Models\Client::findOrFail($request->validate(['client_id' => ['required', 'exists:clients,id']])['client_id']);
        $code = $this->codes->generate(auth('officine')->user()->pharmacy, 'notification', $client);
        $this->codes->notify($code, $client);
        Activity::log('Code envoyé par notification', $code->code.' → '.$client->public_id);

        return redirect()->route('codes.create')->with('status', 'Code '.$code->code.' envoyé à '.$client->public_id.'.');
    }
}
