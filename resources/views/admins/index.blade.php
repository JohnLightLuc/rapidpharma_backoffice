@extends('layouts.app')
@section('section', 'Configuration')
@section('title')
Administrateurs & journal d’audit
@endsection
@section('intro', 'Chaque action d’administration est tracée avec son auteur et l’heure.')
@section('actions')
    @if ($canWrite && auth('admin')->user()->role === 'super')<button type="button" class="btn" data-open="#admin-invite"><span class="ms">person_add</span>Inviter un administrateur</button>@endif
@endsection
@section('content')
@php
    $ago = function ($iso) {
        if (! $iso) return 'Jamais';
        $d = \Illuminate\Support\Carbon::parse($iso);
        $m = (int) $d->diffInMinutes(now());
        return match (true) {
            $m < 15 => 'En ligne',
            $m < 60 => 'Il y a '.$m.' min',
            $d->isToday() => 'Il y a '.intdiv($m, 60).' h',
            $d->isYesterday() => 'Hier',
            default => 'Il y a '.(int) $d->copy()->startOfDay()->diffInDays(today()).' j',
        };
    };
    $states = ['active' => ['Actif', 'ok'], 'invited' => ['Invitation envoyée', 'warn'], 'disabled' => ['Désactivé', 'mute']];
    // Détail lisible d'une entrée du journal.
    $detail = function (?array $meta) {
        if (! $meta) return null;
        $flat = fn ($v) => is_array($v) ? implode(', ', array_map(fn ($x) => is_array($x) ? json_encode($x, JSON_UNESCAPED_UNICODE) : $x, $v)) : (is_bool($v) ? ($v ? 'oui' : 'non') : (string) $v);
        if (isset($meta['before'], $meta['after']) && is_array($meta['after'])) {
            $parts = [];
            foreach ($meta['after'] as $k => $v) { $parts[] = $k.' : '.$flat($meta['before'][$k] ?? '—').' → '.$flat($v); }
            return implode(' · ', $parts) ?: null;
        }
        $labels = ['week' => 'semaine du', 'added' => 'ajout', 'removed' => 'retrait', 'reason' => 'motif', 'role' => 'rôle', 'amount' => 'montant', 'days' => 'jours'];
        return collect($meta)->map(fn ($v, $k) => ($labels[$k] ?? $k).' : '.($k === 'week' ? fdate($v, 'D MMM') : $flat($v)))->implode(' · ');
    };
@endphp
<div class="tbl-wrap">
    <div class="list-bar">
        <a class="chip {{ $tab === 'journal' ? 'on' : '' }}" href="{{ route('admin.admins.index') }}">Journal d’audit</a>
        <a class="chip {{ $tab === 'equipe' ? 'on' : '' }}" href="{{ route('admin.admins.index', ['onglet' => 'equipe']) }}">Administrateurs <span class="n">{{ count($admins) }}</span></a>
        <span style="flex:1"></span>
        @if ($tab === 'journal')
        <form class="list-search" method="GET" role="search"><span class="ms">search</span><input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Action, cible ou auteur…" aria-label="Rechercher dans le journal"></form>
        <span class="count">{{ $journal['meta']['total'] }} élément{{ $journal['meta']['total'] > 1 ? 's' : '' }}</span>
        @else
        <span class="count">{{ count($admins) }} élément{{ count($admins) > 1 ? 's' : '' }}</span>
        @endif
    </div>
    <div class="tbl-scroll">
    @if ($tab === 'journal')
        <table class="tbl" style="min-width:820px">
            <thead><tr><th>Date</th><th>Auteur</th><th>Action</th><th>Cible</th></tr></thead>
            <tbody>
            @forelse ($journal['data'] as $x)
                @php $d = $detail($x['meta']); @endphp
                <tr>
                    <td style="white-space:nowrap">{{ fdate($x['created_at'], 'DD MMM · HH:mm') }}</td>
                    <td><b>{{ $x['admin'] ?? 'Système' }}</b></td>
                    <td style="white-space:normal">{{ $x['action'] }}@if ($d)<span class="sub" style="white-space:normal;max-width:420px">{{ \Illuminate\Support\Str::limit($d, 160) }}</span>@endif</td>
                    <td>{{ $x['target'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="tbl-empty">Aucune action.</td></tr>
            @endforelse
            </tbody>
        </table>
    @else
        <table class="tbl" style="min-width:760px">
            <thead><tr><th>Administrateur</th><th>Rôle</th><th>Dernière connexion</th><th>Statut</th></tr></thead>
            <tbody>
            @foreach ($admins as $a)
                <tr data-href="{{ route('admin.admins.show', $a['id']) }}">
                    <td><b>{{ $a['name'] }}</b><span class="sub">{{ $a['email'] }}</span></td>
                    <td>{{ $roles[$a['role']]['label'] ?? $a['role_label'] }}</td>
                    <td>{{ $a['status'] === 'invited' ? 'Invitation jusqu’au '.fdate($a['invite_expires_at'], 'DD MMM · HH:mm') : $ago($a['last_login_at']) }}</td>
                    <td><span class="pill pill-{{ $states[$a['status']][1] ?? 'mute' }}">{{ $states[$a['status']][0] ?? $a['status'] }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    </div>
    @if ($tab === 'journal')@include('partials.pager', ['meta' => $journal['meta']])@endif
</div>
@endsection
@push('overlays')
@if ($canWrite && auth('admin')->user()->role === 'super')
<div id="admin-invite" data-overlay @if (! $errors->any()) hidden @endif>
    <div class="modal-veil" data-close></div>
    <form class="modal" method="POST" action="{{ route('admin.admins.invite') }}" style="width:min(560px,calc(100vw - 32px))">@csrf
        <div class="modal-h"><div><b>Inviter un administrateur</b><span class="muted" style="font-size:12.5px">Un lien d’activation valable 48 h est envoyé par e-mail. Le compte s’active avec un code OTP.</span></div><button type="button" class="round round-sm" data-close><span class="ms">close</span></button></div>
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px">
            <label class="field">Nom complet<input class="input" name="name" maxlength="120" required value="{{ old('name') }}" placeholder="ex. Koné Mariam"></label>
            <label class="field">Téléphone<input class="input" name="phone" maxlength="20" value="{{ old('phone') }}" placeholder="+225 07 00 00 00 00"><small class="faint">Facultatif · reçoit les codes OTP</small></label>
        </div>
        <label class="field">E-mail professionnel<input class="input" type="email" name="email" required value="{{ old('email') }}" placeholder="prenom.nom@rapidpharma.ci"></label>
        <div class="field">Rôle
            <div class="role-grid">
                @foreach ($roles as $k => $r)
                    <label class="role-opt"><input type="radio" name="role" value="{{ $k }}" required @checked(old('role', 'support') === $k)><span class="dot"></span><span><b>{{ $r['label'] }}</b><small>{{ $r['description'] }}</small></span></label>
                @endforeach
            </div>
        </div>
        <label class="field">Message d’accueil<textarea class="input" name="message" rows="3" maxlength="500" placeholder="Facultatif · ajouté à l’e-mail d’invitation">{{ old('message') }}</textarea></label>
        <div class="modal-f"><button type="button" class="btn btn-ghost" data-close>Annuler</button><button class="btn"><span class="ms">send</span>Envoyer l’invitation</button></div>
    </form>
</div>
@endif
@endpush
