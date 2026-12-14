@extends('layouts.app')
@section('section', 'Mon compte')
@section('title', $tabs[$tab][1])
@section('intro', 'Gérez vos informations personnelles, votre sécurité, vos notifications et vos sessions actives.')
@section('content')
@php
    $initials = collect(preg_split('/\s+/', trim($profile['name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $date = fn (?string $at) => $at ? \Illuminate\Support\Carbon::parse($at)->setTimezone(config('app.timezone'))->locale('fr')->isoFormat('D MMM YYYY · HH:mm') : '—';
    $ago = function (?string $at) {
        if (! $at) return '—';
        $at = \Illuminate\Support\Carbon::parse($at)->setTimezone(config('app.timezone'))->locale('fr');
        $m = (int) $at->diffInMinutes(now(), true);
        return match (true) { $m < 2 => 'maintenant', $m < 60 => "il y a {$m} min", $at->isToday() => 'il y a '.intdiv($m, 60).' h', $at->isYesterday() => 'hier, '.$at->format('H:i'), default => $at->isoFormat('D MMM, HH:mm') };
    };
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:16px;align-items:start" class="profile">
    <nav class="card" style="padding:10px;gap:2px" aria-label="Rubriques du compte">
        @foreach ($tabs as $k => [$i, $l])
            <a href="{{ route('admin.profile', ['onglet' => $k]) }}" class="pop-item" style="height:44px;border-radius:12px;font-weight:600;gap:12px;{{ $tab === $k ? 'background:#E3F2EE;color:#0A4A40' : '' }}" @if ($tab === $k) aria-current="page" @endif><span class="ms" style="{{ $tab === $k ? '' : 'color:#55676C' }}">{{ $i }}</span>{{ $l }}</a>
        @endforeach
    </nav>
    <div class="card" style="padding:22px;gap:18px;grid-column:span 3">
        @if ($tab === 'info')
            <div class="row" style="gap:16px"><span class="avatar" style="width:72px;height:72px;font-size:24px;line-height:72px">{{ $initials }}</span><div style="display:flex;flex-direction:column;gap:6px"><span style="font:600 18px Poppins;color:#0A4A40">{{ $profile['name'] }}</span><span class="pill pill-ok">{{ $profile['role_label'] }}</span></div></div>
            <form method="post" action="{{ route('admin.profile.update') }}" style="display:flex;flex-direction:column;gap:16px">
                @csrf
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
                    <label class="field">Nom complet<input class="input" name="name" value="{{ old('name', $profile['name']) }}" required maxlength="120" autocomplete="name"></label>
                    <label class="field">Téléphone<input class="input" name="phone" value="{{ old('phone', $profile['phone']) }}" inputmode="tel" placeholder="07 07 07 07 07" autocomplete="tel"></label>
                    <label class="field">E-mail<input class="input" value="{{ $profile['email'] }}" readonly style="background:#F6F9F8"></label>
                    <label class="field">Rôle<input class="input" value="{{ $profile['role_label'] }}" readonly style="background:#F6F9F8"></label>
                    <label class="field">Dernière connexion<input class="input" value="{{ $date($profile['last_login_at']) }}" readonly style="background:#F6F9F8"></label>
                </div>
                <div class="note mute"><span class="ms">info</span><span>Votre adresse e-mail sert à recevoir le code de connexion, et votre rôle fixe vos accès : un super-administrateur peut les changer.</span></div>
                <div class="row" style="justify-content:flex-end"><button class="btn btn-primary"><span class="ms">save</span>Enregistrer</button></div>
            </form>
        @elseif ($tab === 'securite')
            <span style="font:600 16px Poppins">Connexion par code</span>
            <div class="row" style="gap:14px;padding:14px 0;border-top:1px solid #EEF2F1;flex-wrap:nowrap"><span class="ico ico-xl"><span class="ms">mark_email_read</span></span><span style="flex:1;display:flex;flex-direction:column;gap:2px"><b style="font:600 14px Poppins">Code à usage unique par e-mail</b><span class="small muted">Le back office n'utilise pas de mot de passe : un code est envoyé à {{ $profile['email'] }} à chaque connexion. Il expire au bout de quelques minutes.</span></span><span class="pill pill-ok">Toujours actif</span></div>
            <div class="row" style="gap:14px;padding:14px 0;border-top:1px solid #EEF2F1;flex-wrap:nowrap"><span class="ico ico-xl"><span class="ms">history</span></span><span style="flex:1;display:flex;flex-direction:column;gap:2px"><b style="font:600 14px Poppins">Durée d'une connexion</b><span class="small muted">Une session se ferme d'elle-même au bout de 12 heures. Chaque connexion est inscrite au journal d'audit.</span></span></div>
            <div class="row" style="gap:14px;padding:14px 0;border-top:1px solid #EEF2F1;flex-wrap:nowrap"><span class="ico ico-xl"><span class="ms">devices</span></span><span style="flex:1;display:flex;flex-direction:column;gap:2px"><b style="font:600 14px Poppins">Appareils connectés</b><span class="small muted">{{ count($profile['sessions']) }} session{{ count($profile['sessions']) > 1 ? 's' : '' }} ouverte{{ count($profile['sessions']) > 1 ? 's' : '' }} sur votre compte.</span></span><a class="btn btn-ghost" href="{{ route('admin.profile', ['onglet' => 'sessions']) }}">Voir les sessions</a></div>
        @elseif ($tab === 'notifications')
            <span style="font:600 16px Poppins">Préférences de notification</span>
            <form method="post" action="{{ route('admin.profile.preferences') }}" style="display:flex;flex-direction:column">
                @csrf
                @foreach ($prefs as $k => [$l, $sub])
                    <label class="switch-line" style="display:flex;gap:14px;padding:14px 0;border-top:1px solid #EEF2F1">
                        <span style="flex:1;display:flex;flex-direction:column;gap:2px"><b style="font:600 14px Poppins">{{ $l }}</b><span class="small muted">{{ $sub }}</span></span>
                        <input type="checkbox" name="prefs[{{ $k }}]" value="1" @checked($profile['notification_prefs'][$k] ?? false)><span class="switch switch-lg"></span>
                    </label>
                @endforeach
                <div class="note info" style="margin-top:6px"><span class="ms">info</span><span>Les autres événements de vos modules (officines sans réponse, articles signalés, organismes, virements) arrivent toujours dans la cloche.</span></div>
                <div class="row" style="justify-content:flex-end;margin-top:14px"><button class="btn btn-primary"><span class="ms">save</span>Enregistrer</button></div>
            </form>
        @else
            <div class="row" style="justify-content:space-between"><span style="font:600 16px Poppins">Sessions actives</span>
                @if (count($profile['sessions']) > 1)
                    <form method="post" action="{{ route('admin.profile.sessions.others') }}">@csrf<button class="btn btn-ghost"><span class="ms">logout</span>Déconnecter les autres</button></form>
                @endif
            </div>
            @foreach ($profile['sessions'] as $s)
                <div class="row" style="gap:12px;padding:12px 0;border-top:1px solid #EEF2F1;flex-wrap:nowrap">
                    <span class="ico ico-xl" style="background:#F2F6F5;color:#0A4A40"><span class="ms">{{ ['phone' => 'smartphone', 'tablet' => 'tablet_mac', 'laptop' => 'laptop_mac'][$s['device']['kind']] ?? 'desktop_windows' }}</span></span>
                    <span style="flex:1;min-width:0;display:flex;flex-direction:column"><b style="font:600 13px Poppins">{{ $s['device']['label'] }}</b><span class="small muted">{{ $s['ip'] ?? 'Adresse inconnue' }} · {{ $s['current'] ? 'maintenant' : $ago($s['last_used_at']) }}</span></span>
                    @if ($s['current'])
                        <span class="pill pill-ok">Cette session</span>
                    @else
                        <form method="post" action="{{ route('admin.profile.sessions.revoke', $s['id']) }}">@csrf<button class="btn btn-ghost" style="color:#A8322A;border-color:#F0C9C5">Déconnecter</button></form>
                    @endif
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
