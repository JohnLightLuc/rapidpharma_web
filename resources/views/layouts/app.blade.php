<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · RapidPharma Pharmacie</title>
    @stack('head')
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0..1,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/officine.css') }}">
</head>
<body>
@php
    $me = auth('officine')->user();
    $ph = $me->pharmacy;
    $counts = \App\Api\Counters::get($me);
    $badges = ['requests.index' => $counts['requests'] ?? 0, 'reservations.index' => $counts['reservations']['to_confirm'] ?? 0, 'conversations.index' => $counts['conversations']['unread'] ?? 0];
    $bell = \App\Api\Notifications::get();
    $place = collect([$ph['commune'] ?? null, $ph['quartier'] ?? null])->filter()->join(' ');
@endphp
<div class="app" data-app>
    <aside class="side" aria-label="Menu principal">
        <div class="side-brand">
            <div class="side-logo"><img src="{{ asset('assets/img/symbole.png') }}" alt=""></div>
            <div class="side-name"><b>RapidPharma</b><small>Espace Pharmacie</small></div>
        </div>
        @if ($me->can('codes'))
            <a class="side-cta" href="{{ route('codes.create') }}"><span class="ms">pin</span><span>Remettre un code</span></a>
        @endif
        @foreach (config('navigation') as [$route, $icon, $label, $right, $sep])
            @if ($sep)<div class="nav-sep">{{ $sep }}</div>@endif
            <a href="{{ route($route) }}" title="{{ $label }}" @class(['nav-item', 'on' => request()->routeIs(\Illuminate\Support\Str::before($route, '.').'*'), 'locked' => ! $me->can($right)])>
                <span class="ms">{{ $icon }}</span><span class="nav-label">{{ $label }}@unless ($me->can($right)) 🔒@endunless</span>
                @if (($badges[$route] ?? 0) && $me->can($right))<span class="nav-badge">{{ $badges[$route] }}</span>@endif
            </a>
        @endforeach
        <div class="side-me">
            <span class="av">{{ \App\Api\Ui::initials($me->name) }}</span>
            <div class="who"><b>{{ $me->name }}</b><small>{{ $me->roleLabel() }} · {{ $me->name }}</small></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button title="Se déconnecter" aria-label="Se déconnecter"><span class="ms" style="font-size:18px">logout</span></button></form>
        </div>
    </aside>
    <div class="scrim" data-toggle-nav></div>
    <main class="main">
        <header class="top">
            <button class="round sm" data-toggle-nav title="Réduire le menu" aria-label="Afficher ou réduire le menu"><span class="ms" style="font-size:22px" data-nav-icon>left_panel_close</span></button>
            <div class="top-title">
                <h1>@yield('title')</h1>
                <p>{{ $ph['name'] }}@if ($place) · {{ $place }}@endif<span class="sync"><span class="ms">sync</span>Synchronisé · {{ now()->format('H:i') }} depuis le web</span></p>
            </div>
            <form method="POST" action="{{ route('availability') }}">@csrf
                <button @class(['avail', 'on' => $ph['available']]) title="{{ $ph['available'] ? 'Ne plus recevoir de requêtes' : 'Recevoir de nouveau les requêtes' }}"><span class="sw"></span>{{ $ph['available'] ? 'Disponible' : 'Indisponible' }}</button>
            </form>
            <button class="round" data-sound title="Son des alertes" aria-label="Son des alertes"><span class="ms" style="font-size:21px">volume_up</span></button>
            <div class="bell" data-bell>
                <button class="round" data-bell-toggle aria-label="Notifications" aria-expanded="false"><span class="ms" style="font-size:22px">notifications</span>@if ($bell['unread'])<span class="dot">{{ $bell['unread'] }}</span>@endif</button>
                <div class="bell-panel" role="dialog" aria-label="Notifications">
                    <div class="bell-head"><b>Notifications</b>@if ($bell['unread'])<form method="POST" action="{{ route('notifications.read') }}">@csrf<button>Tout marquer comme lu</button></form>@endif</div>
                    @forelse ($bell['data'] as $n)
                        @php([$icon, $bg, $color] = \App\Api\Notifications::look($n['type']))
                        <form method="POST" action="{{ route('notifications.open', ['id' => $n['id'], 'type' => $n['type']]) }}">@csrf
                            <button @class(['notif', 'new' => ! $n['read']]) style="width:100%;border:0;cursor:pointer;text-align:left;font:inherit">
                                <span class="ic" style="background:{{ $bg }};color:{{ $color }}"><span class="ms">{{ $icon }}</span></span>
                                <span class="tx"><b>{{ $n['title'] ?? 'Notification' }}</b><span>{{ $n['body'] ?? '' }}</span><small>{{ \App\Api\Ui::ago($n['created_at']) }}</small></span>
                                @unless ($n['read'])<span class="unread"></span>@endunless
                            </button>
                        </form>
                    @empty
                        <div class="empty plain">Aucune notification.</div>
                    @endforelse
                </div>
            </div>
        </header>
        <div class="content">
            <div class="wrap">
                @if (session('status'))<div class="flash" role="status"><span class="ms fill" style="color:var(--g7)">check_circle</span>{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="flash err" role="alert"><span class="ms">error</span>{{ $errors->first() }}</div>@endif
                @yield('content')
            </div>
        </div>
    </main>
</div>
@stack('modals')
<script src="{{ asset('assets/js/officine.js') }}"></script>
@stack('scripts')
</body>
</html>
