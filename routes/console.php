<?php

use App\Models\SearchDispatch;
use Illuminate\Support\Facades\Schedule;

// Requêtes non traitées dans le délai → expirées (comptent dans la série « ignorées »).
Schedule::call(function () {
    SearchDispatch::whereIn('state', ['new', 'seen'])
        ->where('created_at', '<', now()->subMinutes(config('rapidpharma.response_timeout')))
        ->each(function ($d) {
            $d->update(['state' => 'expired']);
            $d->pharmacy->increment('unanswered_streak');
        });
})->everyMinute();
