@extends('layouts.public')
@section('title', 'TalentHub')
@section('bodyclass', 'wide home')
@section('content')
<div class="home-hero">
    <div class="home-text">
        <h1>{{ __('Publiez vos offres, suivez chaque candidature, planifiez sans échanger vingt messages.') }}</h1>
        <p class="prose muted">{{ __('TalentHub réunit le site carrière, le tri des candidatures, les tests en ligne et la prise de rendez-vous dans un seul espace, pour chaque entreprise ou cabinet.') }}</p>
        <div class="row">
            @auth
                <a class="btn" href="{{ route('dashboard') }}">{{ __('Ouvrir mon espace') }}</a>
            @else
                <a class="btn" href="{{ route('register') }}">{{ __('Créer l\'espace de mon entreprise') }}</a>
                <a class="btn ghost" href="{{ route('login') }}">{{ __('Se connecter') }}</a>
            @endauth
        </div>
    </div>
    <figure class="home-photo">
        <img src="{{ asset('img/hero.jpg') }}" width="2000" height="1333" alt="{{ __('Une poignée de main entre une recruteuse et un candidat après un entretien') }}">
        <figcaption>{{ __('Rapprocher les personnes, un entretien à la fois.') }}<br>{{ __('Relier les talents aux bonnes opportunités.') }}</figcaption>
    </figure>
</div>
@endsection
