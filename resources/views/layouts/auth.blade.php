<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · RapidPharma Administration</title>
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,300..600,0..1,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ filemtime(public_path('assets/css/admin.css')) }}">
</head>
<body>
<div class="auth">
    <section class="auth-side">
        <div class="auth-brand"><div class="side-logo"><img src="{{ asset('assets/img/symbole.png') }}" alt=""></div><div><b>RapidPharma</b><small>Back office · SKATCHI SARL</small></div></div>
        <div class="auth-pitch">
            <h2>Pilotez le réseau des officines en toute sécurité.</h2>
            <p>Validation des pharmacies, recherches, box de collecte, trésorerie et support : un seul espace réservé à l'équipe RapidPharma.</p>
        </div>
        <div class="auth-safe"><span class="ms">shield_lock</span>Accès protégé par code à usage unique. Chaque connexion est tracée au journal d'audit.</div>
    </section>
    <div class="auth-main">
        <div class="auth-form">
            <img class="auth-logo" src="{{ asset('assets/img/logo-horizontal.png') }}" alt="RapidPharma">
            @yield('content')
            <span class="auth-foot">Accès réservé aux administrateurs RapidPharma. Session conservée sur cet appareil jusqu'à déconnexion.</span>
        </div>
    </div>
</div>
<script src="{{ asset('assets/js/admin.js') }}?v={{ filemtime(public_path('assets/js/admin.js')) }}"></script>
</body>
</html>
