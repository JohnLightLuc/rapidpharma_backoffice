@extends('layouts.auth')
@section('content')
<form method="POST" action="{{ route('admin.invite.accept', $token) }}" class="auth-form" style="animation:none">
    @csrf
    <div class="auth-title"><span class="kicker">Invitation</span><h1>Activer votre compte</h1><p>Vous êtes invité à rejoindre le back office RapidPharma. Après l'activation, nous vous envoyons un code de connexion par e-mail.</p></div>
    @include('auth.messages')
    <button class="btn btn-xl">Activer mon compte<span class="ms">arrow_forward</span></button>
</form>
@endsection
