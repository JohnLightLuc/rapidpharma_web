<?php

namespace App\Http\Controllers\Officine;

use App\Http\Controllers\Controller;
use App\Models\PharmacyActivity;
use App\Models\SearchResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $pid = auth('officine')->user()->pharmacy_id;
        $from = now()->subDays((int) $request->get('days', 7));

        return view('activity.index', [
            'stats' => [
                'responses' => SearchResponse::where('pharmacy_id', $pid)->where('created_at', '>=', $from)->count(),
                'avg' => (int) SearchResponse::where('pharmacy_id', $pid)->where('created_at', '>=', $from)->avg('answer_seconds'),
                'fees' => \App\Models\Reservation::where('pharmacy_id', $pid)->where('paid_at', '>=', $from)->sum('fee_pharmacy'),
            ],
            'logs' => PharmacyActivity::with('user')->where('pharmacy_id', $pid)->latest('created_at')->paginate(40)->withQueryString(),
        ]);
    }
}
