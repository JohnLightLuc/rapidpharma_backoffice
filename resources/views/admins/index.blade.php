@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Administrateurs')
@section('content')
@if ($canWrite)
<form class="card" method="POST" action="{{ route('admin.admins.invite') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end">
    @csrf
    <div class="field"><label>Nom complet</label><input class="input" name="name" required></div>
    <div class="field"><label>E-mail</label><input class="input" type="email" name="email" required></div>
    <div class="field"><label>Téléphone</label><input class="input" name="phone"></div>
    <div class="field"><label>Rôle</label><select class="input" name="role">@foreach ($roles as $k => $r)<option value="{{ $k }}">{{ $r['label'] }}</option>@endforeach</select></div>
    <button class="btn btn-primary"><span class="ms">person_add</span>Inviter</button>
</form>
@endif
<div class="card">
    <div class="actions" style="justify-content:flex-end;margin-bottom:8px"><a class="btn btn-outline" href="{{ route('admin.admins.journal') }}"><span class="ms">history</span>Journal d'audit</a></div>
    <table class="table">
        <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th></tr></thead>
        <tbody>@foreach ($admins as $a)<tr><td><a href="{{ route('admin.admins.show', $a) }}">{{ $a->name }}</a></td><td>{{ $a->email }}</td><td>{{ $roles[$a->role]['label'] ?? $a->role }}</td><td>@include('partials.status', ['status' => $a->status])</td><td>{{ $a->last_login_at?->diffForHumans() ?? '—' }}</td></tr>@endforeach</tbody>
    </table>
</div>
@endsection
