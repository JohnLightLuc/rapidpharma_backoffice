@extends('layouts.app')
@section('section', 'Configuration · Administrateurs')
@section('title', $a['name'])
@section('content')
@php($self = $a['id'] === auth('admin')->id())
@php($super = auth('admin')->user()->role === 'super')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;align-items:start">
    <div class="card" style="display:flex;flex-direction:column;gap:10px">
        <h2 style="margin:0;font-size:16px">Compte</h2>
        <div>@include('partials.status', ['status' => $a['status']])</div>
        <div><small style="color:var(--rp-muted)">E-mail</small><br>{{ $a['email'] }}</div>
        <div><small style="color:var(--rp-muted)">Téléphone</small><br>{{ $a['phone'] ?? '—' }}</div>
        <div><small style="color:var(--rp-muted)">Dernière connexion</small><br>@jourheure($a['last_login_at'])</div>
        @if ($a['status'] === 'invited')<div><small style="color:var(--rp-muted)">Invitation valable jusqu'au</small><br>@jourheure($a['invite_expires_at'])</div>@endif
        @if ($canWrite && $super && ! $self)
            <form method="POST" action="{{ route('admin.admins.role', $a['id']) }}" class="field">@csrf
                <label for="role">Rôle</label>
                <select class="input" id="role" name="role">@foreach ($roles as $k => $r)<option value="{{ $k }}" @selected($a['role'] === $k)>{{ $r['label'] }}</option>@endforeach</select>
                <button class="btn btn-primary">Modifier le rôle</button>
            </form>
            @if ($a['status'] === 'invited')
                <form method="POST" action="{{ route('admin.admins.resend', $a['id']) }}">@csrf<button class="btn btn-outline">Renvoyer l'invitation</button></form>
            @endif
            <form method="POST" action="{{ route('admin.admins.status', $a['id']) }}">@csrf
                @if ($a['status'] === 'disabled')
                    <button name="status" value="active" class="btn btn-outline">Réactiver le compte</button>
                @else
                    <button name="status" value="disabled" class="btn btn-danger" onclick="return confirm('Désactiver ce compte ? Ses connexions seront fermées.')">Désactiver le compte</button>
                @endif
            </form>
        @elseif ($canWrite && ! $super)
            <small style="color:var(--rp-muted)">Seul un super-administrateur peut modifier un compte.</small>
        @endif
    </div>
    <div class="card">
        <h2 style="margin:0 0 4px;font-size:16px">Accès · {{ $roles[$a['role']]['label'] ?? $a['role'] }}</h2>
        <p style="margin:0 0 12px;color:var(--rp-muted)">{{ $roles[$a['role']]['description'] ?? '' }}</p>
        <table class="table">
            @foreach ($modules as [$key, $label, $icon])
                @php($acc = $a['access'][$key] ?? null)
                <tr><td><span class="ms" style="font-size:18px;color:var(--rp-green-700)">{{ $icon }}</span> {{ $label }}</td><td style="text-align:right">@if ($acc === 'w')<span class="pill pill-ok">Modification</span>@elseif ($acc === 'r')<span class="pill pill-info">Lecture</span>@else<span class="pill pill-mute">Aucun</span>@endif</td></tr>
            @endforeach
        </table>
    </div>
</div>
<p><a href="{{ route('admin.admins.journal', ['q' => $a['email']]) }}">Actions sur ce compte dans le journal</a></p>
@endsection
