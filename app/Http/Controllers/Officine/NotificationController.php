<?php

namespace App\Http\Controllers\Officine;

use App\Api\ApiClient;
use App\Api\Notifications;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Cloche de l'en-tête : ouvrir une notification la marque comme lue. */
class NotificationController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function open(Request $request, string $id)
    {
        $this->api->post('notifications/read', ['id' => $id]);
        Notifications::forget();
        $route = Notifications::look((string) $request->query('type'))[3];

        return redirect()->route($request->user('officine')->can(collect(config('navigation'))->firstWhere(0, $route)[3] ?? 'home') ? $route : 'dashboard');
    }

    public function readAll()
    {
        $this->api->post('notifications/read');
        Notifications::forget();

        return back();
    }
}
