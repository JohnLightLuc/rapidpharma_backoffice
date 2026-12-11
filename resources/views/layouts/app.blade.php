<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Back office') · RapidPharma</title>
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
    @stack('head')
</head>
<body>
@php($me = auth('admin')->user())
@php($badges = app(\App\Api\Dashboard::class)->badges())
<div class="layout">
    <aside class="sidebar">
        <div class="brand"><img src="{{ asset('assets/img/symbole.png') }}" alt=""><span class="brand-text">RapidPharma</span></div>
        @foreach (config('navigation') as $section)
            @php($items = collect($section['items'])->filter(fn ($i) => $me->canRead($i[0])))
            @if ($items->isNotEmpty())
                <div class="nav-section">{{ $section['section'] }}</div>
                @foreach ($items as [$key, $label, $icon, $route])
                    <a href="{{ route($route) }}" title="{{ $label }}" class="nav-item {{ request()->routeIs($route, preg_replace('/\.(index|edit)$/', '.*', $route)) ? 'active' : '' }}">
                        <span class="ms">{{ $icon }}</span><span class="nav-label">{{ $label }}</span>
                        @if ($n = $badges[['kyc' => 'applications', 'tickets' => 'tickets'][$key] ?? ''] ?? 0)<span class="nav-badge nav-label">{{ $n }}</span>@endif
                    </a>
                @endforeach
            @endif
        @endforeach
    </aside>
    <div>
        <header class="topbar">
            <button class="btn btn-outline" data-toggle-nav aria-label="Afficher ou masquer le menu"><span class="ms">menu</span></button>
            <div style="flex:1;min-width:0">
                <div class="crumb">@yield('section')</div>
                <h1>@yield('title')</h1>
            </div>
            <div style="display:flex;align-items:center;gap:8px;color:var(--rp-ink)">
                <span class="ms" style="font-size:28px;color:var(--rp-green-700)">account_circle</span>
                <span><b style="display:block;font-size:13px">{{ $me->name }}</b><small style="color:var(--rp-muted)">{{ $me->role_label ?? config('roles.'.$me->role.'.label') }}</small></span>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn btn-outline" title="Déconnexion"><span class="ms">logout</span></button></form>
        </header>
        <main class="main">
            @if ($notConnected ?? false)<div class="flash err">Cet écran n'est pas encore relié à l'API : il montre des données de démonstration, en lecture seule.</div>@endif
            @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="flash err">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('assets/js/admin.js') }}"></script>
@stack('scripts')
</body>
</html>
