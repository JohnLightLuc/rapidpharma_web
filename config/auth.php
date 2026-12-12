<?php

return [
    'defaults' => ['guard' => 'officine', 'passwords' => 'members'],
    'guards' => ['officine' => ['driver' => 'session', 'provider' => 'members']],
    // Comptes lus dans l'API (App\Api\ApiUserProvider) : même compte que l'application mobile.
    'providers' => ['members' => ['driver' => 'api']],
    'passwords' => [],
];
