<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\Activity;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'to_confirm'); // to_confirm | to_pickup | picked | expired
        $pid = auth('officine')->user()->pharmacy_id;
        $counts = Reservation::where('pharmacy_id', $pid)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        return view('reservations.index', [
            'reservations' => Reservation::with('client', 'search')->where('pharmacy_id', $pid)->where('status', $tab)->orderBy('expires_at')->paginate(20)->withQueryString(),
            'tab' => $tab, 'counts' => $counts,
        ]);
    }

    public function show(Reservation $reservation)
    {
        $this->own($reservation);

        return view('reservations.show', ['r' => $reservation->load('client', 'search')]);
    }

    public function confirm(Reservation $reservation)
    {
        $this->own($reservation);
        $reservation->update(['status' => 'to_pickup']);
        Activity::log('Mise de côté confirmée', $reservation->pickup_code);

        return back()->with('status', 'Produits mis de côté. Le patient est prévenu.');
    }

    public function refuse(Request $request, Reservation $reservation)
    {
        $this->own($reservation);
        $request->validate(['reason' => ['required', 'string', 'max:200']]);
        $reservation->update(['status' => 'refused']);
        Activity::log('Mise de côté refusée', $reservation->pickup_code);

        return redirect()->route('reservations.index')->with('status', 'Mise de côté refusée.');
    }

    /** Retrait au comptoir : saisie du code de retrait présenté par le patient. */
    public function pickup(Request $request)
    {
        $code = strtoupper(preg_replace('/\s+/', '', $request->validate(['pickup_code' => ['required', 'string']])['pickup_code']));
        $r = Reservation::where('pharmacy_id', auth('officine')->user()->pharmacy_id)
            ->whereRaw("REPLACE(pickup_code, ' ', '') = ?", [$code])->first();
        if (! $r) {
            return back()->withErrors(['pickup_code' => 'Code de retrait inconnu.']);
        }
        if ($r->status === 'expired' || $r->expires_at->isPast()) {
            return back()->withErrors(['pickup_code' => 'Délai de retrait dépassé.']);
        }
        $r->update(['status' => 'picked']);
        Activity::log('Retrait effectué', $r->pickup_code);

        return redirect()->route('reservations.show', $r)->with('status', 'Retrait validé. Montant à encaisser : '.number_format($r->total_counter, 0, ',', ' ').' F.');
    }

    private function own(Reservation $r): void
    {
        abort_unless($r->pharmacy_id === auth('officine')->user()->pharmacy_id, 404);
    }
}
