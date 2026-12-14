<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Back office') · RapidPharma Administration</title>
    <link rel="icon" href="{{ asset('assets/img/symbole.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,300..600,0..1,0" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ filemtime(public_path('assets/css/admin.css')) }}">
    @stack('head')
</head>
<body>
@php
    $me = auth('admin')->user();
    $dashboard = app(\App\Api\Dashboard::class);
    $badges = $dashboard->badges();
    $initials = collect(preg_split('/\s+/', trim($me->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $roleLabel = $me->role_label ?? config('roles.'.$me->role.'.label');
    $notifications = app(\App\Api\Notifications::class)->latest();
@endphp
<div class="app" data-app>
    <aside class="side" aria-label="Menu principal">
        <div class="side-head">
            <div class="side-logo"><img src="{{ asset('assets/img/symbole.png') }}" alt=""></div>
            <div class="side-brand"><b>RapidPharma</b><small>Administration · SKATCHI SARL</small></div>
            <button type="button" class="side-round" data-toggle-nav title="Masquer le menu" aria-label="Masquer ou afficher le menu"><span class="ms when-full">left_panel_close</span><span class="ms when-mini">left_panel_open</span></button>
        </div>
        @foreach (config('navigation') as $section)
            @php($items = collect($section['items'])->filter(fn ($i) => $me->canRead($i[0])))
            @if ($items->isNotEmpty())
                <span class="side-sep">{{ $section['section'] }}</span><span class="side-rule"></span>
                @foreach ($items as $item)
                    @php([$key, $label, $icon, $route] = $item)
                    @php($n = $badges[$item[4] ?? ['kyc' => 'applications', 'tickets' => 'tickets', 'garde' => 'garde', 'orgs' => 'organismes'][$key] ?? ''] ?? 0)
                    <a href="{{ route($route) }}" title="{{ $label }}" class="nav {{ request()->routeIs($route, preg_replace('/\.(index|edit)$/', '.*', $route)) ? 'on' : '' }}">
                        <span class="ms">{{ $icon }}</span><span class="nav-l">{{ $label }}</span>
                        @if ($n)<span class="nav-b">{{ $n }}</span>@endif
                    </a>
                @endforeach
            @endif
        @endforeach
        <div style="flex:1;min-height:12px"></div>
        <div class="side-foot">
            <span class="avatar">{{ $initials }}</span>
            <a class="side-me" href="{{ route('admin.profile') }}"><b>{{ $me->name }}</b><small>{{ $roleLabel }}</small></a>
            <form method="POST" action="{{ route('admin.logout') }}" class="inline">@csrf<button class="side-round" title="Déconnexion" aria-label="Déconnexion"><span class="ms">logout</span></button></form>
        </div>
    </aside>
    <div class="side-overlay" data-close-nav></div>

    <main class="main">
        <header class="top">
            <button type="button" class="round top-menu" data-toggle-nav title="Afficher le menu" aria-label="Afficher le menu"><span class="ms">menu</span></button>
            <form class="search" method="GET" action="{{ View::hasSection('search') ? url()->current() : route('admin.search') }}" role="search">
                <span class="ms">search</span>
                @if (View::hasSection('search'))
                    @foreach (request()->except(['q', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                @endif
                <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="@yield('search', 'Rechercher une officine, un client, une requête…')" aria-label="Rechercher">
            </form>
            <div style="flex:1"></div>
            <button type="button" class="round" data-open="#notifs" title="Notifications" aria-label="Notifications">
                <span class="ms">notifications</span>
                @if ($notifications['unread'])<span class="dot">{{ $notifications['unread'] }}</span>@endif
            </button>
            <div class="me" data-menu>
                <button type="button" class="me-btn" data-menu-toggle aria-haspopup="true">
                    <span class="avatar">{{ $initials }}</span>
                    <span class="who"><b>{{ $me->name }}</b><small>{{ $roleLabel }}</small></span>
                    <span class="ms">expand_more</span>
                </button>
                <div class="pop" role="menu">
                    <div class="pop-head"><span class="avatar">{{ $initials }}</span><span><b>{{ $me->name }}</b><small>{{ $me->email }}</small></span></div>
                    @foreach ([['person', 'Mon profil', 'info'], ['lock', 'Sécurité et connexion', 'securite'], ['notifications', 'Notifications', 'notifications'], ['devices', 'Sessions actives', 'sessions']] as [$i, $l, $t])
                        <a class="pop-item" role="menuitem" href="{{ route('admin.profile', ['onglet' => $t]) }}"><span class="ms">{{ $i }}</span>{{ $l }}</a>
                    @endforeach
                    <div class="pop-rule"></div>
                    <form method="POST" action="{{ route('admin.logout') }}" class="inline">@csrf<button class="pop-item danger" role="menuitem"><span class="ms">logout</span>Déconnexion</button></form>
                </div>
            </div>
        </header>

        <div class="scroll">
            <div class="page">
                @hasSection('back')<a class="back" href="@yield('back')"><span class="ms">chevron_left</span>@yield('back_label', 'Retour')</a>@endif
                @unless (View::hasSection('no_header'))
                <div class="hdr">
                    <div class="hdr-t">
                        <span class="kicker">@yield('section')</span>
                        <h1>@yield('heading', View::yieldContent('title'))</h1>
                        @hasSection('intro')<p>@yield('intro')</p>@endif
                    </div>
                    @hasSection('actions')<div class="hdr-a">@yield('actions')</div>@endif
                </div>
                @endunless
                @if (session('status'))<div class="flash" role="status"><span class="ms">check_circle</span>{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="flash err" role="alert"><span class="ms">error</span>{{ $errors->first() }}</div>@endif
                @yield('content')
            </div>
        </div>
    </main>
</div>

{{-- Notifications de l'administrateur : chacun lit les siennes --}}
<div id="notifs" hidden>
    <div class="veil" data-close></div>
    <aside class="drawer" aria-label="Notifications" data-notifs>
        <div class="drawer-h" style="padding-bottom:12px">
            <div style="flex:1"><b>Notifications</b><small>{{ $notifications['unread'] ? $notifications['unread'].' non lue'.($notifications['unread'] > 1 ? 's' : '') : 'Tout est lu' }}</small></div>
            @if ($notifications['unread'])
                <form method="post" action="{{ route('admin.notifications.read-all') }}">@csrf<button class="btn-link-sm"><span class="ms">done_all</span>Tout marquer comme lu</button></form>
            @endif
            <button type="button" class="round round-sm" data-close title="Fermer"><span class="ms">close</span></button>
        </div>
        <div class="notif-tabs" role="tablist">
            @foreach (\App\Api\Notifications::TABS as $k => $l)
                <button type="button" role="tab" data-notif-tab="{{ $k }}" class="{{ $k === 'all' ? 'on' : '' }}" aria-selected="{{ $k === 'all' ? 'true' : 'false' }}">{{ $l }}<span>{{ $notifications['counts'][$k] ?? 0 }}</span></button>
            @endforeach
        </div>
        <div class="drawer-b" style="padding:8px 12px 16px;gap:2px">
            @foreach ($notifications['groups'] as $label => $items)
                <span class="notif-group" data-notif-group>{{ $label }}</span>
                @foreach ($items as $n)
                    <a class="notif {{ $n['read'] ? '' : 'unread' }}" href="{{ route('admin.notifications.open', $n['id']) }}" data-tab="{{ $n['tab'] }}" data-unread="{{ $n['read'] ? 0 : 1 }}">
                        <span class="ico ico-xl" style="width:38px;height:38px;border-radius:11px;background:{{ $n['icon'][1] }};color:{{ $n['icon'][2] }}"><span class="ms" style="font-size:20px">{{ $n['icon'][0] }}</span></span>
                        <span><b>{{ $n['title'] }}</b>@if ($n['sub'])<small>{{ $n['sub'] }}</small>@endif<i>{{ $n['when'] }}</i></span>
                        @unless ($n['read'])<span class="unread-dot"></span>@endunless
                    </a>
                @endforeach
            @endforeach
            <div class="empty" data-notif-empty @if ($notifications['groups']) hidden @endif><span class="ms">notifications_off</span><b>Tout est à jour</b><span>Aucune notification pour le moment.</span></div>
        </div>
        <div class="drawer-f"><a class="btn btn-ghost" href="{{ route('admin.profile', ['onglet' => 'notifications']) }}"><span class="ms">tune</span>Préférences de notification</a></div>
    </aside>
</div>
@stack('overlays')
<script src="{{ asset('assets/js/admin.js') }}?v={{ filemtime(public_path('assets/js/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
