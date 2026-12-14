{{-- En-tête de l'inscription : 3 étapes visibles (la vérification du numéro fait partie de « Titulaire »). --}}
@php($shown = [1 => 1, 2 => 2, 3 => 2, 4 => 3][$step])
@php($back = [1 => route('login'), 2 => route('signup.show', 1), 3 => route('signup.show', 2), 4 => route('signup.show', 2)][$step])
@section('header')
<div class="row">
    <a class="round sm" href="{{ $back }}" aria-label="Retour"><span class="ms">arrow_back</span></a>
    <img src="{{ asset('assets/img/logo-horizontal.png') }}" alt="RapidPharma" style="height:28px">
    <span class="grow"></span><span class="muted" style="font-size:13px">Étape {{ $shown }} sur 3</span>
</div>
<div class="sign-steps">@foreach ([1 => 'Officine', 2 => 'Titulaire', 3 => 'Pièces'] as $n => $l)<div @class(['on' => $n <= $shown])>{{ $l }}</div>@endforeach</div>
@endsection
