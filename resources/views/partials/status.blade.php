@php
$map = [
    'active' => ['Active', 'ok'], 'inactive' => ['Inactive', 'mute'], 'pending' => ['En vérification', 'warn'], 'more' => ['Complément demandé', 'warn'],
    'suspended' => ['Suspendue', 'ko'], 'removed' => ['Retirée', 'mute'], 'rejected' => ['Refusée', 'ko'],
    'diffusing' => ['En diffusion', 'info'], 'answered' => ['Répondue', 'ok'], 'reserved' => ['Réservée', 'ok'], 'stopped' => ['Arrêtée', 'mute'],
    'no_answer' => ['Sans réponse', 'warn'], 'recredited' => ['Recréditée', 'info'],
    'new' => ['Nouveau', 'warn'], 'in_progress' => ['En cours', 'info'], 'waiting' => ['En attente', 'mute'], 'solved' => ['Résolu', 'ok'], 'closed' => ['Clôturé', 'mute'],
    'success' => ['Réussi', 'ok'], 'failed' => ['Échoué', 'ko'], 'refunded' => ['Remboursé', 'info'],
    'invited' => ['Invité', 'warn'], 'disabled' => ['Désactivé', 'ko'],
    'review' => ['En relecture', 'warn'], 'draft' => ['Brouillon', 'mute'], 'refused' => ['Refusée', 'ko'], 'open' => ['Ouverte', 'info'],
    'to_confirm' => ['À confirmer', 'warn'], 'to_pickup' => ['À retirer', 'info'], 'picked' => ['Retirée', 'ok'], 'expired' => ['Expirée', 'mute'],
    'seen' => ['Vue', 'info'], 'ignored' => ['Ignorée', 'mute'], 'published' => ['Publié', 'ok'], 'reported' => ['Signalé', 'ko'],
];
[$l, $c] = $map[$status] ?? [$status, 'mute'];
@endphp
<span class="pill pill-{{ $c }}">{{ $l }}</span>
