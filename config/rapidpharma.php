<?php

return [
    'search_code' => [
        'length' => 6,
        'alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789', // sans 0/O, 1/I
        'validity_hours' => (int) env('RP_SEARCH_CODE_HOURS', 24),
    ],
    'response_timeout' => (int) env('RP_RESPONSE_TIMEOUT', 30),
    'reservation' => [
        'fee' => (int) env('RP_RESERVATION_FEE', 100),
        'pharmacy_share' => (int) env('RP_RESERVATION_PHARMACY_SHARE', 30),
        'hold_hours' => (int) env('RP_RESERVATION_HOLD_HOURS', 4),
    ],
    'box' => [
        'capacity' => (int) env('RP_BOX_CAPACITY', 40),
        'alert_threshold' => (int) env('RP_BOX_ALERT_THRESHOLD', 85),
    ],
    'otp' => ['length' => 6, 'ttl' => 10, 'max_attempts' => 3, 'lock' => 15, 'resend' => 30],
];
