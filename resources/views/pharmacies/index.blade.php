@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Pharmacies')
@section('content')
<div class="card">
    @include('partials.filters', ['tabs' => ['' => 'Toutes', 'active' => 'Actives', 'inactive' => 'Inactives', 'suspended' => 'Suspendues', 'removed' => 'Retirées'], 'placeholder' => 'Nom, code, commune, quartier'])
    <table class="table">
        <thead><tr><th>Code</th><th>Officine</th><th>Commune</th><th>Box</th><th>Requêtes sans réponse de suite</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td>{{ $x['code'] }}</td><td><a href="{{ route('admin.pharmacies.show', $x['code']) }}">{{ $x['name'] }}</a>@if ($x['garde_until']) <span class="pill pill-info">De garde</span>@endif</td><td>{{ $x['commune'] ?? $x['ville'] }}</td><td>{{ $x['box'] ?? '—' }}</td><td>{{ $x['unanswered_streak'] }}</td><td>@include('partials.status', ['status' => $x['status']])</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucune pharmacie.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
