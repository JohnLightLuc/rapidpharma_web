<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Connexion') · RapidPharma Pharmacie</title>
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0..1,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/officine.css') }}">
</head>
<body>
@hasSection('split')
<div class="auth">
    <aside class="auth-side">
        <div class="auth-brand"><span class="lg"><img src="{{ asset('assets/img/symbole.png') }}" alt=""></span>RapidPharma <span>Pharmacie</span></div>
        <div class="auth-pitch">
            <b>L'espace de votre officine, au comptoir comme au bureau.</b>
            <span>Remettez des codes de recherche, répondez aux requêtes en moins de 15 secondes, gérez vos mises de côté et vos agréments.</span>
        </div>
        <div class="auth-foot">service de SKATCHI SARL</div>
    </aside>
    <main class="auth-main">
        <div class="auth-box">
            <img src="{{ asset('assets/img/logo-horizontal.png') }}" alt="RapidPharma" style="height:30px;align-self:flex-start">
            @if (session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="flash err" role="alert"><span class="ms">error</span>{{ $errors->first() }}</div>@endif
            @yield('content')
        </div>
    </main>
</div>
@else
<div @class(['guest', 'center' => View::hasSection('center')])>
    <div class="guest-col">
        @hasSection('header')@yield('header')@else<img src="{{ asset('assets/img/logo-horizontal.png') }}" alt="RapidPharma" style="height:30px;align-self:flex-start">@endif
        @if (session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="flash err" role="alert"><span class="ms">error</span>{{ $errors->first() }}</div>@endif
        @yield('content')
    </div>
</div>
@endif
<script src="{{ asset('assets/js/officine.js') }}"></script>
@stack('scripts')
</body>
</html>
