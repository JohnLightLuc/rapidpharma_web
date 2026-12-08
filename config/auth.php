<?php

return [
    'defaults' => ['guard' => 'officine', 'passwords' => 'pharmacy_users'],
    'guards' => ['officine' => ['driver' => 'session', 'provider' => 'pharmacy_users']],
    'providers' => ['pharmacy_users' => ['driver' => 'eloquent', 'model' => App\Models\PharmacyUser::class]],
    'passwords' => [],
];
