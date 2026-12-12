<?php

return [
    // Adresse de l'API, avec /api/v1. Délai de réponse en secondes. Toutes les données viennent de l'API.
    'api' => [
        'url' => env('API_URL', 'http://localhost:8000/api/v1'),
        'timeout' => (int) env('API_TIMEOUT', 10),
    ],
];
