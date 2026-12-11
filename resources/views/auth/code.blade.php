@extends('layouts.auth')
@section('content')
<form method="POST" action="{{ route('admin.login.verify') }}">
    @csrf
    <a href="{{ route('admin.login') }}" style="display:flex;align-items:center;gap:4px"><span class="ms">arrow_back</span>Changer d'e-mail</a>
    <div>
        <h1 style="margin:0;font-size:24px;color:var(--rp-green-900)">Code de vérification</h1>
        <p style="margin:4px 0 0;color:var(--rp-muted)">Code à 6 chiffres envoyé à <b>{{ $email }}</b>. Valable {{ $minutes }} minutes.</p>
    </div>
    <div class="otp">
        @for ($i = 0; $i < 6; $i++)<input inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Chiffre {{ $i + 1 }}">@endfor
    </div>
    <input type="hidden" name="code">
    @include('auth.messages')
    <button class="btn btn-primary" style="height:48px;justify-content:center">Se connecter</button>
</form>
<form method="POST" action="{{ route('admin.login.resend') }}" style="position:absolute;bottom:32px;display:flex;gap:10px;align-items:center">
    @csrf
    <button class="btn btn-outline" data-resend @disabled($resend > 0)>Renvoyer le code</button>
    <small data-countdown="{{ $resend }}" style="color:var(--rp-muted)">{{ $resend > 0 ? "Renvoyer dans {$resend} s" : '' }}</small>
</form>
@endsection
