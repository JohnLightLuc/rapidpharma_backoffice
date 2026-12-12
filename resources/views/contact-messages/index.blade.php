@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Messages du site')
@section('content')
@php($profiles = ['patient' => 'Patient', 'pharmacie' => 'Pharmacie', 'partenaire' => 'Partenaire', 'autre' => 'Autre'])
<div class="grid-kpi">
    <div class="kpi"><span class="l"><span class="ms" style="color:var(--rp-amber)">mark_email_unread</span>Nouveaux</span><span class="v">{{ $counts['new'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms" style="color:var(--rp-blue)">pending</span>En cours</span><span class="v">{{ $counts['in_progress'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms" style="color:var(--rp-red)">person_off</span>Non assignés</span><span class="v">{{ $counts['unassigned'] }}</span></div>
</div>
<form class="actions" method="GET" role="search">
    <select class="input" name="status" style="width:auto" onchange="this.form.submit()" aria-label="Statut">
        @foreach (['active' => 'À traiter', 'new' => 'Nouveaux', 'in_progress' => 'En cours', 'done' => 'Traités'] as $k => $l)<option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $l }}</option>@endforeach
    </select>
    <select class="input" name="profile" style="width:auto" onchange="this.form.submit()" aria-label="Profil">
        @foreach (['all' => 'Tous les profils'] + $profiles as $k => $l)<option value="{{ $k }}" @selected($filters['profile'] === $k)>{{ $l }}</option>@endforeach
    </select>
    <label class="btn btn-outline"><input type="checkbox" name="mine" value="1" @checked(request('mine')) onchange="this.form.submit()"> Assignés à moi</label>
    <input class="input" style="width:240px;height:40px" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Référence, nom, contact, texte" aria-label="Référence, nom, contact, texte">
    <button class="btn btn-outline">Rechercher</button>
</form>
<div class="card">
    <table class="table">
        <thead><tr><th>Réf.</th><th>Visiteur</th><th>Profil</th><th>Message</th><th>Statut</th><th>Assigné à</th><th>{{ $filters['status'] === 'done' ? 'Traité le' : 'Reçu le' }}</th></tr></thead>
        <tbody>
        @forelse ($data as $m)
            <tr>
                <td><a href="{{ route('admin.contact-messages.show', $m['ref']) }}">{{ $m['ref'] }}</a></td>
                <td>{{ $m['name'] }}<br><small style="color:var(--rp-muted)">{{ $m['contact'] }}</small></td>
                <td>{{ $profiles[$m['profile']] ?? '—' }}</td>
                <td style="max-width:360px">{{ $m['excerpt'] }}</td>
                <td>@include('partials.status', ['status' => $m['status']])</td>
                <td style="color:{{ $m['assignee'] ? 'inherit' : 'var(--rp-red)' }}">{{ $m['assignee']['name'] ?? 'Non assigné' }}</td>
                <td>@jourheure($filters['status'] === 'done' ? $m['handled_at'] : $m['created_at'])</td>
            </tr>
        @empty
            <tr><td colspan="7" style="color:var(--rp-muted)">Aucun message dans cette vue.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
