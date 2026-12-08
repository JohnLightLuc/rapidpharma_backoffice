@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Paiements')
@section('content')
<div class="card">
    <table class="table">
        <thead><tr><th>Réf.</th><th>Client</th><th>Objet</th><th>Moyen</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead>
        <tbody>
        @forelse ($payments as $x)
            <tr><td>{{ $x->ref }}</td><td>{{ $x->client->public_id }}</td><td>{{ $x->purpose }}</td><td>{{ str_replace('_', ' ', ucfirst($x->method)) }}</td><td>{{ number_format($x->amount, 0, ',', ' ') }} F</td><td>@include('partials.status', ['status' => $x->status])</td><td>{{ $x->created_at->format('d/m/Y H:i') }}</td></tr>
        @empty
            <tr><td colspan="7" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($payments, 'links')) {{ $payments->links() }} @endif
</div>
@endsection
