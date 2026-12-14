<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\Counters;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Mises de côté. Délais, frais et états : règles de l'API. */
class ReservationController extends Controller
{
    public const TABS = ['to_confirm' => 'À confirmer', 'to_pickup' => 'À retirer', 'picked' => 'Retirées', 'expired' => 'Expirées'];

    public const PAYMENTS = ['especes' => 'Espèces', 'orange_money' => 'Orange Money', 'wave' => 'Wave', 'mtn_momo' => 'MTN MoMo', 'assurance_complement' => 'Assurance + complément'];

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $tab = array_key_exists($request->get('tab'), self::TABS) ? $request->get('tab') : 'to_confirm';
        $list = $this->api->get('reservations', ['tab' => $tab, 'page' => max(1, (int) $request->get('page', 1))]);
        $id = (int) $request->get('id') ?: ($list['data'][0]['id'] ?? null);

        return view('reservations.index', [
            'reservations' => $list['data'], 'meta' => $list['meta'], 'counts' => $list['counts'], 'enabled' => $list['enabled'], 'tab' => $tab,
            'r' => $id ? $this->api->get("reservations/{$id}")['data'] : null,
        ]);
    }

    /** Lien direct : la mise de côté s'ouvre dans l'onglet de son état. */
    public function show(int $reservation)
    {
        $r = $this->api->get("reservations/{$reservation}")['data'];

        return redirect()->route('reservations.index', ['tab' => self::tabOf($r['status']), 'id' => $reservation]);
    }

    public static function tabOf(string $status): string
    {
        return array_key_exists($status, self::TABS) ? $status : 'expired';
    }

    public function confirm(int $reservation)
    {
        $this->api->post("reservations/{$reservation}/confirm");
        Counters::forget();

        return redirect()->route('reservations.index', ['tab' => 'to_pickup', 'id' => $reservation])->with('status', 'Produits mis de côté. Le patient est prévenu.');
    }

    public function refuse(Request $request, int $reservation)
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];
        $this->api->post("reservations/{$reservation}/refuse", ['reason' => $reason]);
        Counters::forget();

        return redirect()->route('reservations.index')->with('status', 'Mise de côté refusée. Le patient est prévenu et ses frais lui sont rendus.');
    }

    /** Retrait au comptoir, étape 1 : le code présenté par le patient ouvre sa mise de côté. */
    public function lookup(Request $request)
    {
        $code = $request->validate(['code' => ['required', 'string', 'max:40']])['code'];
        $reservation = $this->api->post('reservations/lookup', ['code' => $code])['data'];

        return redirect()->route('reservations.show', $reservation['id']);
    }

    /** Étape 2 : ordonnance vérifiée et produits payés au comptoir. */
    public function pickup(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'counter_payment' => ['required', 'in:'.implode(',', array_keys(self::PAYMENTS))],
            'prescription_checked' => ['accepted'],
        ], ['prescription_checked.accepted' => 'Vérifiez l\'ordonnance originale avant la remise.']);
        $reservation = $this->api->post('reservations/pickup', ['prescription_checked' => true] + $data)['data'];
        Counters::forget();

        return redirect()->route('reservations.index', ['tab' => 'picked', 'id' => $reservation['id']])->with('status', 'Retrait enregistré.');
    }
}
