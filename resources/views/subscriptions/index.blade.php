@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Abonnements')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>Client</th><th>Formule</th><th>Prix</th><th>Début</th><th>Fin</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($subs as $x)
            <tr><td>{{ $x->client->public_id }}</td><td>{{ $plans[$x->plan]['label'] ?? $x->plan }}</td><td>{{ number_format($x->price, 0, ',', ' ') }} F</td><td>{{ $x->starts_at->format('d/m/Y') }}</td><td>{{ $x->ends_at->format('d/m/Y') }}</td><td>@include('partials.status', ['status' => $x->status])</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($subs, 'links')) {{ $subs->links() }} @endif
</div>
@endsection
