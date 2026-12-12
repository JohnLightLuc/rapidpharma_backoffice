@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Administrateurs')
@section('content')
@if ($canWrite)
<form class="card" method="POST" action="{{ route('admin.admins.invite') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end">
    @csrf
    <div class="field"><label for="name">Nom complet</label><input class="input" id="name" name="name" maxlength="120" value="{{ old('name') }}" required></div>
    <div class="field"><label for="email">E-mail</label><input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required></div>
    <div class="field"><label for="phone">Téléphone (facultatif)</label><input class="input" id="phone" name="phone" maxlength="20" value="{{ old('phone') }}"></div>
    <div class="field"><label for="role">Rôle</label><select class="input" id="role" name="role">@foreach ($roles as $k => $r)<option value="{{ $k }}" @selected(old('role') === $k)>{{ $r['label'] }}</option>@endforeach</select></div>
    <button class="btn btn-primary"><span class="ms">person_add</span>Inviter</button>
</form>
@endif
<div class="card">
    <div class="actions" style="justify-content:flex-end;margin-bottom:8px"><a class="btn btn-outline" href="{{ route('admin.admins.journal') }}"><span class="ms">history</span>Journal d'audit</a></div>
    <table class="table">
        <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th></tr></thead>
        <tbody>
        @forelse ($admins as $a)
            <tr><td><a href="{{ route('admin.admins.show', $a['id']) }}">{{ $a['name'] }}</a></td><td>{{ $a['email'] }}</td><td>{{ $a['role_label'] ?? $a['role'] }}</td><td>@include('partials.status', ['status' => $a['status']])</td><td>@jourheure($a['last_login_at'])</td></tr>
        @empty
            <tr><td colspan="5" style="color:var(--rp-muted)">Aucun administrateur.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
