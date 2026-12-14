@extends('layouts.auth')
@section('content')
<form method="POST" action="{{ route('admin.login.send') }}" class="auth-form" style="animation:none">
    @csrf
    <div class="auth-title"><span class="kicker">Espace administrateur</span><h1>Connexion au back office</h1><p>Saisissez votre e-mail professionnel. Nous vous envoyons un code de connexion.</p></div>
    <div class="auth-field">
        <label for="email">E-mail professionnel</label>
        <div class="auth-input {{ $errors->any() ? 'err' : '' }}"><span class="ms">mail</span><input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="prenom.nom@rapidpharma.ci"></div>
        @include('auth.messages')
    </div>
    <button class="btn btn-xl">Recevoir un code<span class="ms">arrow_forward</span></button>
</form>
@endsection
