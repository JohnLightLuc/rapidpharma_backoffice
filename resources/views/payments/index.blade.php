@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Paiements')
@section('content')
<form class="card actions" method="GET" role="search" style="align-items:end">
    <div class="field"><label for="q">Recherche</label><input class="input" type="search" id="q" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Référence, téléphone, ID patient"></div>
    <div class="field"><label for="purpose">Motif</label><select class="input" id="purpose" name="purpose"><option value="">Tous</option>@foreach ($purposes as $k => $l)<option value="{{ $k }}" @selected(request('purpose') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="field"><label for="method">Moyen</label><select class="input" id="method" name="method"><option value="">Tous</option>@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="field"><label for="status">Statut</label><select class="input" id="status" name="status"><option value="">Tous</option>@foreach (['pending' => 'En attente', 'success' => 'Réussi', 'failed' => 'Échoué', 'refunded' => 'Remboursé'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="field"><label for="from">Du</label><input class="input" type="date" id="from" name="from" value="{{ request('from') }}"></div>
    <div class="field"><label for="to">Au</label><input class="input" type="date" id="to" name="to" value="{{ request('to') }}"></div>
    <button class="btn btn-outline">Filtrer</button>
</form>
<div class="card">
    <p style="margin:0 0 12px"><b>Encaissé (paiements réussis de cette sélection) : {{ number_format($total_success, 0, ',', ' ') }} F</b></p>
    <table class="table">
        <thead><tr><th>Référence</th><th>Date</th><th>Patient</th><th>Motif</th><th>Moyen</th><th style="text-align:right">Montant</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr><td><a href="{{ route('admin.payments.show', $x['ref']) }}">{{ $x['ref'] }}</a></td><td>@jourheure($x['created_at'])</td><td>{{ $x['client']['id'] }}</td><td>{{ $purposes[$x['purpose']] ?? $x['purpose'] }}@if ($x['plan']) · {{ ucfirst($x['plan']) }}@endif</td><td>{{ $methods[$x['method']] ?? $x['method'] }}</td><td style="text-align:right">{{ number_format($x['amount'], 0, ',', ' ') }} F</td><td>@include('partials.status', ['status' => $x['status']])</td></tr>
        @empty
            <tr><td colspan="7" style="color:var(--rp-muted)">Aucun paiement.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
