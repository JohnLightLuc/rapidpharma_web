@extends('layouts.app')
@section('title', 'Activité')
@section('content')
<div class="actions">@foreach ([7 => '7 jours', 30 => '30 jours', 90 => '3 mois'] as $d => $l)<a class="btn {{ request('days', 7) == $d ? 'btn-primary' : 'btn-outline' }}" href="?days={{ $d }}">{{ $l }}</a>@endforeach</div>
<div class="grid-kpi">
    <div class="kpi"><span class="l">Réponses envoyées</span><span class="v">{{ $stats['responses'] }}</span></div>
    <div class="kpi"><span class="l">Délai moyen de réponse</span><span class="v">{{ gmdate('i:s', $stats['avg']) }}</span></div>
    <div class="kpi"><span class="l">Frais de réservation reversés (30 %)</span><span class="v">{{ number_format($stats['fees'], 0, ',', ' ') }} F</span></div>
</div>
<div class="card"><b>Journal de l'équipe</b><table class="table"><thead><tr><th>Date</th><th>Membre</th><th>Action</th><th>Détail</th><th>Appareil</th></tr></thead>
<tbody>@foreach ($logs as $l)<tr><td>{{ $l->created_at->format('d/m H:i') }}</td><td>{{ $l->user->name ?? '—' }}</td><td>{{ $l->action }}</td><td>{{ $l->target }}</td><td><span class="ms" style="font-size:18px" title="{{ $l->device }}">{{ $l->device === 'mobile' ? 'smartphone' : 'computer' }}</span></td></tr>@endforeach</tbody></table>{{ $logs->links() }}</div>
@endsection
