<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Activité de la pharmacie sur la période choisie, comparée à la période précédente. */
class ActivityController extends Controller
{
    public const PERIODS = ['day' => 'Aujourd\'hui', 'week' => '7 jours', 'month' => '30 jours'];

    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $period = array_key_exists($request->get('period'), self::PERIODS) ? $request->get('period') : 'week';

        return view('activity.index', ['a' => $this->api->get('activity', ['period' => $period])['data'], 'period' => $period]);
    }
}
