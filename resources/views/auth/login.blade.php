@extends('layouts.auth')
@section('content')
<form method="POST" action="{{ route('admin.login.send') }}">
    @csrf
    <img src="{{ asset('assets/img/symbole.png') }}" alt="" style="height:44px;align-self:flex-start">
    <div>
        <h1 style="margin:0;font-size:24px;color:var(--rp-green-900)">Connexion</h1>
        <p style="margin:4px 0 0;color:var(--rp-muted)">Saisissez votre e-mail professionnel. Nous vous envoyons un code à usage unique.</p>
    </div>
    <div class="field">
        <label for="email">E-mail</label>
        <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="prenom.nom@rapidpharma.ci">
        @error('email')<span class="error">{{ $message }}</span>@enderror
    </div>
    <button class="btn btn-primary" style="height:48px;justify-content:center">Recevoir le code<span class="ms">arrow_forward</span></button>
    <small style="color:var(--rp-muted)">Pas encore de compte ? Un super-administrateur doit vous inviter.</small>
</form>
@endsection
