<?php

// Proxys dont les en-têtes X-Forwarded-* (adresse IP du visiteur, HTTPS) sont crus.
// Par défaut : réseau privé seulement, donc le proxy de Coolify.
return ['proxies' => env('TRUSTED_PROXIES') ?: 'private_ranges'];
