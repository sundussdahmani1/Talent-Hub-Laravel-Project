@extends('layouts.public')
@section('title', $title.' | TalentHub')
@section('content')
<div class="hero" style="padding-top:30px">
    <p class="muted" style="font:600 3.2rem var(--font-head);margin:0">{{ $code }}</p>
    <h1>{{ $title }}</h1>
    <p class="prose muted">{{ $text }}</p>
    <p><a class="btn" href="{{ route('home') }}">{{ __('Retour à l\'accueil') }}</a></p>
</div>
@endsection
