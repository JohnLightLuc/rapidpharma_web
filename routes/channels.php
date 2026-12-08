<?php

use Illuminate\Support\Facades\Broadcast;

// Canal privé de l'officine : écouté par le web ET l'application mobile (synchronisation temps réel).
Broadcast::channel('pharmacy.{id}', fn ($user, $id) => (int) $user->pharmacy_id === (int) $id, ['guards' => ['officine']]);
