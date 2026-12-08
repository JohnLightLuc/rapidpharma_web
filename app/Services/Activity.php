<?php

namespace App\Services;

use App\Models\PharmacyActivity;

class Activity
{
    public static function log(string $action, ?string $target = null): void
    {
        $u = auth('officine')->user();
        PharmacyActivity::create(['pharmacy_id' => $u->pharmacy_id, 'pharmacy_user_id' => $u->id, 'action' => $action, 'target' => $target, 'device' => 'web']);
    }
}
