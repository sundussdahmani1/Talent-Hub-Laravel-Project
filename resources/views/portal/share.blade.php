@extends('layouts.public')
@section('title', __('Partage de votre profil'))
@section('content')
<h1>{{ __('Votre accord est demandé') }}</h1>
<p class="prose">{{ __(':agency souhaite transmettre votre profil à :client. Rien n\'est partagé tant que vous n\'avez pas accepté.', ['agency' => $agency->name, 'client' => $client->name]) }}</p>
@if ($share->consented_at || $share->declined_at)
    <p class="tag">{{ $share->consented_at ? __('Vous avez accepté ce partage.') : __('Vous avez refusé ce partage.') }}</p>
@else
    <form method="post" action="{{ route('share.answer', $share->token) }}" class="row">
        @csrf
        <button class="btn" name="accept" value="1">{{ __('J\'accepte le partage') }}</button>
        <button class="btn ghost" name="accept" value="0">{{ __('Je refuse') }}</button>
    </form>
@endif
@endsection
