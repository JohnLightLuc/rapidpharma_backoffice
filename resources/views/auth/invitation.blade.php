@extends('layouts.auth')
@section('content')
<form method="POST" action="{{ route('admin.invite.accept', $token) }}">
    @csrf
    <img src="{{ asset('assets/img/symbole.png') }}" alt="" style="height:44px;align-self:flex-start">
    <div>
        <h1 style="margin:0;font-size:24px;color:var(--rp-green-900)">Activer votre compte</h1>
        <p style="margin:4px 0 0;color:var(--rp-muted)">Vous êtes invité à rejoindre le back office RapidPharma. Après l'activation, nous vous envoyons un code de connexion par e-mail.</p>
    </div>
    @include('auth.messages')
    <button class="btn btn-primary" style="height:48px;justify-content:center">Activer mon compte<span class="ms">arrow_forward</span></button>
</form>
@endsection
