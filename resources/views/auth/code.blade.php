@extends('layouts.auth')
@section('content')
<a class="back" href="{{ route('admin.login') }}"><span class="ms">chevron_left</span>Changer d'e-mail</a>
<form method="POST" action="{{ route('admin.login.verify') }}" class="auth-form" style="animation:none">
    @csrf
    <div class="auth-title"><h1>Entrez le code reçu</h1><p>Code à 6 chiffres envoyé à <b>{{ $email }}</b>. Il expire dans {{ $minutes }} min.</p></div>
    <div class="otp {{ $errors->any() ? 'err' : '' }}">
        @for ($i = 0; $i < 6; $i++)<input inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Chiffre {{ $i + 1 }}">@endfor
    </div>
    <input type="hidden" name="code">
    @include('auth.messages')
    <button class="btn btn-xl">Se connecter</button>
</form>
<div class="resend">
    <span>Pas reçu ?</span>
    <form method="POST" action="{{ route('admin.login.resend') }}">@csrf<button data-resend @disabled($resend > 0)><span data-countdown="{{ $resend }}">{{ $resend > 0 ? "Renvoyer dans {$resend} s" : 'Renvoyer le code' }}</span></button></form>
</div>
@endsection
