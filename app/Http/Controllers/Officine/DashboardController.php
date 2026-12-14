<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\ApiUserProvider;
use App\Api\Counters;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private ApiClient $api) {}

    /** Sans le droit « Tableau de bord », le membre arrive sur le premier écran qui lui est ouvert. */
    public function index(Request $request)
    {
        $member = $request->user('officine');
        if (! $member->can('home')) {
            $first = collect(config('navigation'))->first(fn ($item) => $member->can($item[3]));

            return redirect()->route($first[0] ?? 'profile.edit');
        }

        return view('dashboard', [
            'd' => Counters::keep($this->api->get('dashboard')['data']),
            'requests' => $member->can('reply') ? collect($this->api->get('requests', ['tab' => 'pending'])['data'])->sortBy('closes_at')->take(5)->values()->all() : null,
            'reservations' => $member->can('retrait') ? array_slice(array_merge(
                $this->api->get('reservations', ['tab' => 'to_confirm'])['data'],
                $this->api->get('reservations', ['tab' => 'to_pickup'])['data'],
            ), 0, 5) : null,
        ]);
    }

    /** Interrupteur « Disponible / Indisponible », partagé avec l'application mobile. */
    public function availability(Request $request)
    {
        $available = ! $request->user('officine')->pharmacy['available'];
        $this->api->put('availability', ['available' => $available]);
        ApiUserProvider::forget();

        return back()->with('status', $available ? 'Votre pharmacie reçoit de nouveau les requêtes des patients.' : 'Votre pharmacie ne reçoit plus de nouvelles requêtes.');
    }
}
