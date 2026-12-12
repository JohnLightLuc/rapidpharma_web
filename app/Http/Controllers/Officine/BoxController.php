<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Box de collecte des médicaments périmés : niveau, QR code, dépôts et collectes. */
class BoxController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function show(Request $request)
    {
        $box = $this->api->get('box')['data'];
        if (! $box) {
            return view('box.show', ['box' => null]);
        }
        $deposits = $this->api->get('box/deposits', ['page' => max(1, (int) $request->get('page', 1))]);

        return view('box.show', [
            'box' => $box,
            'deposits' => $deposits['data'],
            'meta' => $deposits['meta'],
            'collections' => $this->api->get('box/collections')['data'],
        ]);
    }

    /** « Collecter » : la box a été vidée, son niveau revient à 0. */
    public function collect()
    {
        $this->api->post('box/collect');

        return back()->with('status', 'Collecte enregistrée : le niveau de la box est remis à 0 %.');
    }
}
