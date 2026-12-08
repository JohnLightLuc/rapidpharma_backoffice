<?php

return [
    'search_price' => (int) env('RP_SEARCH_PRICE', 100),
    'reservation' => [
        'fee' => (int) env('RP_RESERVATION_FEE', 100),
        'pharmacy_share' => (int) env('RP_RESERVATION_PHARMACY_SHARE', 30),
        'hold_hours' => (int) env('RP_RESERVATION_HOLD_HOURS', 4),
        'refundable' => false,
    ],
    'search_code' => [
        'length' => 6,
        'validity_hours' => 24,
        'single_use' => true,
    ],
    'otp' => [
        'length' => (int) env('OTP_LENGTH', 6),
        'ttl' => (int) env('OTP_TTL_MINUTES', 10),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 3),
        'lock' => (int) env('OTP_LOCK_MINUTES', 15),
        'resend' => (int) env('OTP_RESEND_SECONDS', 30),
    ],
    'box' => [
        'capacity' => (int) env('RP_BOX_CAPACITY', 40),
        'alert_threshold' => (int) env('RP_BOX_ALERT_THRESHOLD', 85),
    ],
    'plans' => [
        'mensuel' => ['label' => 'Mensuel', 'price' => 500, 'months' => 1, 'services' => ['recherches_illimitees']],
        'trimestriel' => ['label' => 'Trimestriel', 'price' => 1250, 'months' => 3, 'services' => ['recherches_illimitees']],
        'annuel' => ['label' => 'Annuel', 'price' => 4000, 'months' => 12, 'services' => ['recherches_illimitees', 'rappels', 'boite_pharmacie', 'rendez_vous']],
    ],
    'mobile_money' => ['Orange Money', 'MTN MoMo', 'Moov Money', 'Wave'],
];
