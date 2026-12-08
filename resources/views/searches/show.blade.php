@extends('layouts.app')
@section('section', 'Patients · Recherches')
@section('title', $s->ref)
@section('content')
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
    <div><small>Client</small><br><a href="{{ route('admin.clients.show', $s->client) }}">{{ $s->client->public_id }}</a></div>
    <div><small>Code</small><br>{{ $s->code->code }} · {{ $s->code->pharmacy->name }} ({{ $s->code->channel }})</div>
    <div><small>Mode</small><br>{{ ucfirst($s->mode) }} · rayon {{ $s->radius_km }} km</div>
    <div><small>Statut</small><br>@include('partials.status', ['status' => $s->status])</div>
</div>
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Réponses des officines</h2>
    <table class="table"><thead><tr><th>Officine</th><th>Disponibilité</th><th>Total</th><th>Délai</th></tr></thead>
    <tbody>@forelse ($s->responses as $r)<tr><td>{{ $r->pharmacy->name }}</td><td>{{ ['all' => 'Tout disponible', 'partial' => 'Partiel', 'none' => 'Indisponible'][$r->kind] }}</td><td>{{ number_format($r->total, 0, ',', ' ') }} F</td><td>{{ gmdate('i:s', $r->answer_seconds) }}</td></tr>@empty<tr><td colspan="4" style="color:var(--rp-muted)">Aucune réponse.</td></tr>@endforelse</tbody></table>
</div>
@if ($s->reservation)
<div class="card"><b>Réservation</b> · code {{ $s->reservation->pickup_code }} · frais {{ $s->reservation->fee }} F ({{ $s->reservation->fee_pharmacy }} F officine / {{ $s->reservation->fee_platform }} F RapidPharma) · à régler au comptoir {{ number_format($s->reservation->total_counter, 0, ',', ' ') }} F · retrait avant {{ $s->reservation->expires_at->format('d/m H:i') }}</div>
@endif
@if ($canWrite && $s->status === 'no_answer')
<form method="POST" action="{{ route('admin.searches.recredit', $s) }}">@csrf<button class="btn btn-primary"><span class="ms">replay</span>Recréditer {{ config('rapidpharma.search_price') }} F</button></form>
@endif
@endsection
