@php
$map = [
    'active' => ['Active', 'ok'], 'inactive' => ['Inactive', 'mute'], 'pending' => ['À valider', 'warn'], 'more' => ['Complément demandé', 'warn'],
    'suspended' => ['Suspendue', 'ko'], 'removed' => ['Retirée', 'mute'], 'rejected' => ['Refusée', 'ko'],
    'diffusing' => ['En diffusion', 'info'], 'answered' => ['Répondue', 'ok'], 'reserved' => ['Réservée', 'ok'], 'stopped' => ['Arrêtée', 'mute'],
    'no_answer' => ['Sans réponse', 'warn'], 'recredited' => ['Recréditée', 'info'],
    'new' => ['Nouveau', 'warn'], 'in_progress' => ['En cours', 'info'], 'waiting' => ['En attente', 'mute'], 'solved' => ['Résolu', 'ok'], 'done' => ['Traité', 'ok'], 'closed' => ['Clôturé', 'mute'],
    'success' => ['Réussi', 'ok'], 'failed' => ['Échoué', 'ko'], 'refunded' => ['Remboursé', 'info'],
    'invited' => ['Invité', 'warn'], 'disabled' => ['Désactivé', 'ko'], 'deleted' => ['Supprimé', 'mute'], 'expired' => ['Expiré', 'mute'], 'cancelled' => ['Annulé', 'mute'],
    'review' => ['À relire', 'warn'], 'published' => ['Publié', 'ok'], 'reported' => ['Signalé', 'ko'],
];
[$l, $c] = $map[$status] ?? [$status, 'mute'];
@endphp
<span class="pill pill-{{ $c }}">{{ $l }}</span>
