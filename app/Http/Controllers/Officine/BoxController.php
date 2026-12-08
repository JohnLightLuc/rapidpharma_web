<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\BoxCollection;
use App\Services\Activity;

class BoxController extends Controller
{
    /** Box de la pharmacie : statut, niveau de remplissage, code, QR code, photo, description, dépôts. */
    public function show()
    {
        $box = auth('officine')->user()->pharmacy->box;

        return view('box.show', [
            'box' => $box,
            'deposits' => $box?->deposits()->with('client', 'items')->latest('scanned_at')->paginate(15),
            'collections' => $box?->collections()->latest('collected_at')->limit(10)->get(),
        ]);
    }

    /** « Collecter » : la box a été vidée, le niveau de remplissage est actualisé à 0 %. */
    public function collect()
    {
        $u = auth('officine')->user();
        $box = $u->pharmacy->box;
        abort_unless($box, 404);
        BoxCollection::create(['collection_box_id' => $box->id, 'items' => $box->fill, 'collected_by_type' => 'pharmacy', 'collected_by_id' => $u->id, 'collected_at' => now()]);
        $box->update(['fill' => 0, 'last_collected_at' => now()]);
        Activity::log('Box collectée', $box->code);

        return back()->with('status', 'Collecte enregistrée : niveau de remplissage remis à 0 %.');
    }
}
