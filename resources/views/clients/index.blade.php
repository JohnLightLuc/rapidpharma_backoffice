@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Clients')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>ID</th><th>Nom</th><th>Téléphone</th><th>Porte-monnaie</th><th>Recherches</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($clients as $x)
            <tr><td><a href="{{ route('admin.clients.show', $x) }}">{{ $x->public_id }}</a></td><td>{{ $x->prenoms }} {{ $x->nom }}</td><td>{{ $x->phone }}</td><td>{{ number_format($x->wallet, 0, ',', ' ') }} F</td><td>{{ $x->searches_count }}</td><td>@include('partials.status', ['status' => $x->status])</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($clients, 'links')) {{ $clients->links() }} @endif
</div>
@endsection
