<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\Counters;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Recherches de patients reçues par la pharmacie. L'API garde le délai, l'état et la série de requêtes ignorées. */
class RequestController extends Controller
{
    public const TABS = ['pending' => 'En attente', 'answered' => 'Traitées', 'ended' => 'Terminées'];

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $tab = array_key_exists($request->get('tab'), self::TABS) ? $request->get('tab') : 'pending';
        $list = $this->api->get('requests', ['tab' => $tab, 'page' => max(1, (int) $request->get('page', 1))]);
        // En attente : les plus anciennes en tête, celles qui vont se clore d'abord.
        $rows = $tab === 'pending' ? collect($list['data'])->sortBy('closes_at')->values()->all() : $list['data'];
        $id = (int) $request->get('id') ?: ($rows[0]['id'] ?? null);

        return view('requests.index', [
            'requests' => $rows, 'meta' => $list['meta'], 'pending' => $list['pending_count'], 'tab' => $tab,
            'r' => $id ? $this->api->get("requests/{$id}")['data'] : null,
        ]);
    }

    /** Ancien lien direct vers une requête : elle s'ouvre dans la liste de son onglet. */
    public function show(int $dispatch)
    {
        $r = $this->api->get("requests/{$dispatch}")['data'];
        $tab = match (true) {
            in_array($r['state'], ['new', 'seen'], true) => 'pending',
            $r['state'] === 'answered' && $r['search_status'] === 'diffusing' => 'answered',
            default => 'ended',
        };

        return redirect()->route('requests.index', ['tab' => $tab, 'id' => $dispatch]);
    }

    /** Réponse ligne par ligne. « Rien n'est disponible » envoie une liste vide. */
    public function respond(Request $request, int $dispatch)
    {
        $lines = $request->boolean('none') ? [] : collect($request->input('lines', []))
            ->filter(fn ($line) => is_array($line) && trim((string) ($line['n'] ?? '')) !== '')
            ->map(fn (array $line) => [
                'n' => trim($line['n']),
                'q' => max(1, (int) ($line['q'] ?? 1)),
                'available' => (bool) ($line['available'] ?? false),
                'unit_price' => ($line['available'] ?? false) && is_numeric($line['unit_price'] ?? null) ? (int) $line['unit_price'] : null,
                'equivalent' => ($line['available'] ?? false) ? null : (trim((string) ($line['equivalent'] ?? '')) ?: null),
            ])->values()->all();
        if (! $request->boolean('none') && ! $lines) {
            return back()->withInput()->withErrors(['lines' => 'Ajoutez au moins un produit, ou indiquez que rien n\'est disponible.']);
        }

        $this->api->post("requests/{$dispatch}/answer", ['lines' => $lines]);
        Counters::forget();

        return redirect()->route('requests.index', ['tab' => 'answered', 'id' => $dispatch])->with('status', 'Réponse envoyée au patient.');
    }

    public function ignore(int $dispatch)
    {
        $this->api->post("requests/{$dispatch}/ignore");
        Counters::forget();

        return redirect()->route('requests.index')->with('status', 'Requête ignorée.');
    }
}
