<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Connexion') · RapidPharma Pharmacie</title>
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/officine.css') }}">
</head>
<body>
<div style="min-height:100vh;display:flex;justify-content:center;padding:32px 16px">
    <div style="width:100%;max-width:640px;display:flex;flex-direction:column;gap:18px">
        <img src="{{ asset('assets/img/logo-horizontal.png') }}" alt="RapidPharma" style="height:32px;align-self:flex-start">
        @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
        @yield('content')
    </div>
</div>
<script src="{{ asset('assets/js/officine.js') }}"></script>
</body>
</html>
