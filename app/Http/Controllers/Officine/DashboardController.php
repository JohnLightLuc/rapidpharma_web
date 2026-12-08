<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\SearchCode;
use App\Models\SearchDispatch;
use App\Services\Activity;

class DashboardController extends Controller
{
    public function index()
    {
        $p = auth('officine')->user()->pharmacy;
        $today = now()->startOfDay();

        return view('dashboard', [
            'p' => $p,
            'kpis' => [
                ['Requêtes reçues', SearchDispatch::where('pharmacy_id', $p->id)->where('created_at', '>=', $today)->count(), 'inbox'],
                ['Réponses envoyées', SearchDispatch::where('pharmacy_id', $p->id)->where('state', 'answered')->where('updated_at', '>=', $today)->count(), 'send'],
                ['Codes remis', SearchCode::where('pharmacy_id', $p->id)->where('issued_at', '>=', $today)->count(), 'pin'],
                ['Mises de côté', Reservation::where('pharmacy_id', $p->id)->where('created_at', '>=', $today)->count(), 'inventory_2'],
            ],
            'pending' => SearchDispatch::with('search')->where('pharmacy_id', $p->id)->whereIn('state', ['new', 'seen'])->latest()->limit(5)->get(),
            'toPickup' => Reservation::with('client')->where('pharmacy_id', $p->id)->whereIn('status', ['to_confirm', 'to_pickup'])->orderBy('expires_at')->limit(5)->get(),
            'box' => $p->box,
        ]);
    }

    /** Interrupteur « Disponible / Indisponible » : partagé avec l'application mobile. */
    public function availability()
    {
        $p = auth('officine')->user()->pharmacy;
        $p->update(['available' => ! $p->available]);
        Activity::log($p->available ? 'Officine disponible' : 'Officine indisponible');

        return back();
    }
}
