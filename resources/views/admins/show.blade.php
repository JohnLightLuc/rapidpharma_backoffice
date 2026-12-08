@extends('layouts.app')
@section('section', 'Configuration · Administrateurs')
@section('title', $a->name)
@section('content')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;align-items:start">
    <div class="card" style="display:flex;flex-direction:column;gap:10px">
        <h2 style="margin:0;font-size:16px">Compte</h2>
        <div>@include('partials.status', ['status' => $a->status])</div>
        <div><small style="color:var(--rp-muted)">E-mail</small><br>{{ $a->email }}</div>
        <div><small style="color:var(--rp-muted)">Téléphone</small><br>{{ $a->phone ?? '—' }}</div>
        <div><small style="color:var(--rp-muted)">Dernière connexion</small><br>{{ $a->last_login_at?->format('d/m/Y H:i') ?? 'Jamais' }}</div>
        <div><small style="color:var(--rp-muted)">Créé le</small><br>{{ $a->created_at->format('d/m/Y') }}</div>
        @if ($canWrite && ! $a->is(auth('admin')->user()))
            <form method="POST" action="{{ route('admin.admins.role', $a) }}" class="field">@csrf
                <label>Rôle</label>
                <select class="input" name="role">@foreach ($roles as $k => $r)<option value="{{ $k }}" @selected($a->role === $k)>{{ $r['label'] }}</option>@endforeach</select>
                <button class="btn btn-primary">Modifier le rôle</button>
            </form>
            <form method="POST" action="{{ route('admin.admins.status', $a) }}">@csrf
                <input type="hidden" name="status" value="{{ $a->status === 'disabled' ? 'active' : 'disabled' }}">
                <button class="btn {{ $a->status === 'disabled' ? 'btn-outline' : 'btn-danger' }}" onclick="return confirm('Confirmer ?')">{{ $a->status === 'disabled' ? 'Réactiver le compte' : 'Désactiver le compte' }}</button>
            </form>
        @endif
    </div>
    <div class="card">
        <h2 style="margin:0 0 4px;font-size:16px">Accès · {{ $roles[$a->role]['label'] }}</h2>
        <p style="margin:0 0 12px;color:var(--rp-muted)">{{ $roles[$a->role]['description'] }}</p>
        <table class="table">
            @foreach ($modules as [$key, $label, $icon])
                @php($acc = $a->accessTo($key))
                <tr><td><span class="ms" style="font-size:18px;color:var(--rp-green-700)">{{ $icon }}</span> {{ $label }}</td><td style="text-align:right">@if ($acc === 'w')<span class="pill pill-ok">Modification</span>@elseif ($acc === 'r')<span class="pill pill-info">Lecture</span>@else<span class="pill pill-mute">Aucun</span>@endif</td></tr>
            @endforeach
        </table>
    </div>
</div>
<div class="card">
    <h2 style="margin:0 0 12px;font-size:16px">Activité récente</h2>
    <table class="table"><tbody>
        @forelse ($logs as $l)<tr><td>{{ $l->created_at->format('d/m/Y H:i') }}</td><td>{{ $l->action }}</td><td>{{ $l->target }}</td></tr>
        @empty<tr><td style="color:var(--rp-muted)">Aucune action enregistrée.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
