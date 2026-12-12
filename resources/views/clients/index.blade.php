@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Clients')
@section('content')
<div class="card">
    @include('partials.filters', ['tabs' => ['' => 'Tous', 'active' => 'Actifs', 'suspended' => 'Suspendus', 'deleted' => 'Supprimés'], 'placeholder' => 'Identifiant, téléphone, nom, e-mail'])
    <table class="table">
        <thead><tr><th>ID</th><th>Nom</th><th>Téléphone</th><th>Porte-monnaie</th><th>Recherches</th><th>Inscrit le</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td><a href="{{ route('admin.clients.show', $x['id']) }}">{{ $x['id'] }}</a></td><td>{{ $x['name'] ?: '—' }}</td><td>{{ $x['phone'] ?? '—' }}</td><td>{{ number_format($x['wallet'], 0, ',', ' ') }} F</td><td>{{ $x['searches'] }}</td><td>@jour($x['created_at'])</td><td>@include('partials.status', ['status' => $x['status']])</td></tr>
        @empty
            <tr><td colspan="7" style="color:var(--rp-muted)">Aucun patient.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
