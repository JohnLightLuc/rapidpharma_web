<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Activité · {{ $name }} · {{ $periodLabel }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0..1,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/officine.css') }}">
    <style>
        body { background: #fff; }
        .sheet { max-width: 960px; margin: 0 auto; padding: 32px 24px; display: flex; flex-direction: column; gap: 20px; }
        .card { break-inside: avoid; }
        table { width: 100%; border-collapse: collapse; font: 400 12px var(--font); }
        th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid var(--line2); }
        th { font: 600 11px var(--font); color: var(--mut); text-transform: uppercase; }
        @media print { .sheet { padding: 0; } .tip { display: none !important; } }
    </style>
</head>
<body>
@use('App\Api\Ui')
@php($f = $a['figures'])
<div class="sheet">
    <div class="row">
        <img src="{{ asset('assets/img/symbole.png') }}" alt="" style="width:40px;height:40px">
        <div class="grow"><b style="font:600 20px var(--font);color:var(--g9)">Activité de l'officine · {{ $periodLabel }}</b><br><span class="muted small">{{ $name }} · du {{ Ui::day($a['from'], true) }} au {{ Ui::day($a['to'], true) }} · édité le {{ now()->format('d/m/Y à H:i') }}</span></div>
        <button class="btn no-print" onclick="window.print()"><span class="ms">print</span>Imprimer / PDF</button>
    </div>
    @if (in_array('kpis', $sections, true))
        <div class="kpis act" style="grid-template-columns:repeat(5,1fr)">
            @php($kpis = [['pin', $f['codes'], 'Codes remis'], ['inbox', $f['requests'], 'Requêtes reçues'], ['timer', Ui::duration($f['answer_seconds']), 'Délai moyen de réponse'], ['directions_walk', $f['reservations'], 'Patients orientés'], ['inventory', $f['pickups'], 'Mises de côté retirées']])
            @foreach ($kpis as [$icon, $value, $label])<div class="kpi-v"><span class="ms">{{ $icon }}</span><b>{{ $value }}</b><span>{{ $label }}</span></div>@endforeach
        </div>
    @endif
    @if (in_array('chart', $sections, true))
        <div class="card p20"><span class="card-title">Évolution des requêtes</span>@include('activity._chart', ['chart' => $a['chart'], 'period' => $a['period']])</div>
    @endif
    @if (in_array('members', $sections, true))
        <div class="card p20"><span class="card-title">Activité par membre</span>
            <table><tr><th>Membre</th><th>Codes remis</th><th>Réponses</th><th>Délai moyen</th><th>Retraits</th><th>Messages</th><th>Articles</th></tr>
            @foreach ($a['members'] as $m)<tr><td><b>{{ $m['name'] }}</b> · {{ Ui::role($m) }}</td><td>{{ $m['codes'] }}</td><td>{{ $m['responses'] }}</td><td>{{ Ui::duration($m['answer_seconds']) }}</td><td>{{ $m['pickups'] }}</td><td>{{ $m['messages'] }}</td><td>{{ $m['articles'] }}</td></tr>@endforeach
            </table>
        </div>
    @endif
    @if (in_array('journal', $sections, true))
        <div class="card p20"><span class="card-title">Journal détaillé</span>
            <table><tr><th>Date</th><th>Membre</th><th>Action</th><th>Détail</th></tr>
            @forelse ($journal as $l)<tr><td>{{ Ui::when($l['at']) }}</td><td>{{ $l['member']['name'] ?? '' }}</td><td>{{ $l['action'] }}</td><td>{{ $l['details'] ?? $l['target'] }}</td></tr>@empty<tr><td colspan="4">Aucune action sur la période.</td></tr>@endforelse
            </table>
        </div>
    @endif
    <span class="muted tiny">Chaque action est horodatée et tracée avec son auteur (règle RG-11).</span>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
