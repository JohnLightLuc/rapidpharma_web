<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · RapidPharma Pharmacie</title>
    @stack('head')
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0..1,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/officine.css') }}">
</head>
<body>
@php($me = auth('officine')->user())
@php($ph = $me->pharmacy)
@php($counts = \App\Api\Counters::get($me))
@php($badges = ['requests.index' => $counts['requests'] ?? 0, 'reservations.index' => $counts['reservations']['to_confirm'] ?? 0, 'conversations.index' => $counts['conversations']['unread'] ?? 0])
<div class="layout">
    <aside class="sidebar">
        <div class="brand"><img src="{{ asset('assets/img/symbole.png') }}" alt=""><span class="brand-text">{{ $ph['name'] }}</span></div>
        @foreach (config('navigation') as [$route, $icon, $label, $right, $sep])
            @if ($sep)<div class="nav-section">{{ $sep }}</div>@endif
            <a href="{{ route($route) }}" title="{{ $label }}" class="nav-item {{ request()->routeIs(\Illuminate\Support\Str::before($route, '.').'*') ? 'active' : '' }}" @unless($me->can($right)) style="opacity:.55" @endunless>
                <span class="ms">{{ $icon }}</span><span class="nav-label">{{ $label }}</span>
                @unless($me->can($right))<span class="ms nav-label" style="font-size:15px;margin-left:auto">lock</span>@endunless
                @if (($badges[$route] ?? 0) && $me->can($right))<span class="nav-badge">{{ $badges[$route] }}</span>@endif
            </a>
        @endforeach
        <div style="flex:1"></div>
        <div style="display:flex;align-items:center;gap:10px;padding:12px 6px;border-top:1px solid rgba(255,255,255,.12)">
            <span class="ms" style="font-size:30px">account_circle</span>
            <span class="nav-label" style="line-height:1.3"><b style="display:block;font-size:13px">{{ $me->name }}</b><small style="color:#9CC9BE">{{ $me->isTitulaire() ? 'Titulaire' : 'Assistant' }}</small></span>
        </div>
    </aside>
    <div>
        <header class="topbar">
            <button class="btn btn-outline" data-toggle-nav aria-label="Afficher ou masquer le menu"><span class="ms">menu</span></button>
            <h1 style="flex:1;min-width:0">@yield('title')</h1>
            <small style="display:flex;align-items:center;gap:4px;color:var(--rp-muted)"><span class="ms" style="font-size:16px">sync</span>Synchronisé avec l'application mobile</small>
            <form method="POST" action="{{ route('availability') }}">@csrf
                <button class="avail {{ $ph['available'] ? 'on' : 'off' }}"><span class="ms">{{ $ph['available'] ? 'toggle_on' : 'toggle_off' }}</span>{{ $ph['available'] ? 'Disponible' : 'Indisponible' }}</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline" title="Déconnexion"><span class="ms">logout</span></button></form>
        </header>
        <main class="main">
            @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('assets/js/officine.js') }}"></script>
@stack('scripts')
</body>
</html>
