@extends('layouts.app')
@section('section', 'Support & qualité')
@section('title', 'Tickets de support')
@section('content')
<div class="grid-kpi">
    <div class="kpi"><span class="l"><span class="ms" style="color:var(--rp-amber)">mark_email_unread</span>Nouveaux</span><span class="v">{{ $counts['new'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms" style="color:var(--rp-blue)">pending</span>En cours</span><span class="v">{{ $counts['in_progress'] }}</span></div>
    <div class="kpi"><span class="l"><span class="ms" style="color:var(--rp-red)">person_off</span>Non assignés</span><span class="v">{{ $counts['unassigned'] }}</span></div>
</div>
<form class="actions" method="GET" role="search">
    <select class="input" name="status" style="width:auto" onchange="this.form.submit()" aria-label="Statut">
        @foreach (['active' => 'Actifs', 'new' => 'Nouveaux', 'in_progress' => 'En cours', 'waiting' => 'En attente', 'solved' => 'Résolus', 'closed' => 'Clôturés'] as $k => $l)<option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $l }}</option>@endforeach
    </select>
    <select class="input" name="origin" style="width:auto" onchange="this.form.submit()" aria-label="Origine">
        @foreach (['all' => 'Tous', 'client' => 'Patients', 'pharmacy' => 'Pharmacies'] as $k => $l)<option value="{{ $k }}" @selected($filters['origin'] === $k)>{{ $l }}</option>@endforeach
    </select>
    <label class="btn btn-outline"><input type="checkbox" name="mine" value="1" @checked(request('mine')) onchange="this.form.submit()"> Assignés à moi</label>
    <input class="input" style="width:240px;height:40px" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Référence, sujet, élément lié" aria-label="Référence, sujet, élément lié">
    <button class="btn btn-outline">Rechercher</button>
</form>
<div class="card">
    <table class="table">
        <thead><tr><th>Réf.</th><th>Demandeur</th><th>Sujet</th><th>Catégorie</th><th>Priorité</th><th>Statut</th><th>Assigné à</th><th>Mis à jour</th></tr></thead>
        <tbody>
        @forelse ($data as $t)
            <tr>
                <td><a href="{{ route('admin.tickets.show', $t['ref']) }}">{{ $t['ref'] }}</a></td>
                <td><span class="ms" style="font-size:16px">{{ $t['origin'] === 'client' ? 'person' : 'local_pharmacy' }}</span> {{ $t['requester']['name'] ?: '—' }}</td>
                <td>{{ $t['subject'] }}</td>
                <td>{{ ucfirst($t['category']) }}</td>
                <td>@if ($t['priority'] === 'haute')<span class="pill pill-ko">Haute</span>@else {{ ucfirst($t['priority']) }} @endif</td>
                <td>@include('partials.status', ['status' => $t['status']])</td>
                <td style="color:{{ $t['assignee'] ? 'inherit' : 'var(--rp-red)' }}">{{ $t['assignee']['name'] ?? 'Non assigné' }}</td>
                <td>@jourheure($t['updated_at'])</td>
            </tr>
        @empty
            <tr><td colspan="8" style="color:var(--rp-muted)">Aucun ticket dans cette vue.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
