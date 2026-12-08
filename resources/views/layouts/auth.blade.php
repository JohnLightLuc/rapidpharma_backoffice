<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · RapidPharma Admin</title>
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body>
<div class="auth-wrap">
    <section class="auth-side">
        <img src="{{ asset('assets/img/logo-horizontal.png') }}" alt="RapidPharma" style="height:44px;align-self:flex-start;filter:brightness(0) invert(1)">
        <div>
            <h2 style="font-size:34px;line-height:1.2;margin:0 0 12px;font-weight:600">Pilotez tout le réseau RapidPharma.</h2>
            <p style="color:#BFE0D7;max-width:460px;margin:0">Officines, patients, box de collecte, finances et support, depuis un seul espace sécurisé.</p>
        </div>
        <small style="color:#9CC9BE">Accès réservé à l'équipe SKATCHI SARL · Connexions journalisées</small>
    </section>
    <section class="auth-form">@yield('content')</section>
</div>
<script src="{{ asset('assets/js/admin.js') }}"></script>
</body>
</html>
