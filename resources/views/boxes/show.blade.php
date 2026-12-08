@extends('layouts.app')
@section('section', 'Officines · Box de collecte')
@section('title', $box->code.' · '.$box->pharmacy->name)
@section('content')
@php($pct = $box->fillPercent())
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px">
    <div class="card" style="display:flex;flex-direction:column;gap:12px">
        <div class="actions" style="justify-content:space-between"><b>Statut</b>@include('partials.status', ['status' => $box->status])</div>
        <div><b>Remplissage</b> · {{ $box->fill }} / {{ $box->capacity }} dépôts ({{ $pct }} %)<div class="gauge {{ $pct >= 85 ? 'warn' : '' }}" style="margin-top:6px"><span style="width:{{ $pct }}%"></span></div></div>
        <div><b>Adresse</b><br>{{ $box->address() }}</div>
        <div><b>Description</b><br>{{ $box->description }}</div>
        <div><b>Installée le</b> {{ $box->installed_at->format('d/m/Y') }} · <b>Dernière collecte</b> {{ $box->last_collected_at?->format('d/m/Y H:i') ?? '—' }}</div>
        @if ($canWrite)
        <div class="actions">
            <form method="POST" action="{{ route('admin.boxes.collect', $box) }}">@csrf<button class="btn btn-primary"><span class="ms">recycling</span>Collecter</button></form>
            <form method="POST" action="{{ route('admin.boxes.toggle', $box) }}">@csrf<button class="btn {{ $box->status === 'active' ? 'btn-danger' : 'btn-outline' }}">{{ $box->status === 'active' ? 'Désactiver' : 'Activer' }}</button></form>
        </div>
        @endif
    </div>
    <div class="card" style="display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center">
        <img alt="QR code {{ $box->code }}" width="200" height="200" src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={{ urlencode($box->qr_payload) }}">
        <b style="font-size:20px;letter-spacing:1px">{{ $box->code }}</b>
        <small style="color:var(--rp-muted)">Le client scanne ce QR code avant chaque dépôt.</small>
        @if ($box->photo_path)<img src="{{ asset('storage/'.$box->photo_path) }}" alt="Photo de la box" style="width:100%;border-radius:14px">@endif
    </div>
</div>
<div class="card">
    <h2 style="margin:0 0 12px;font-size:16px">Dépôts identifiés</h2>
    <table class="table">
        <thead><tr><th>Date</th><th>Client</th><th>Médicaments</th></tr></thead>
        <tbody>
        @forelse ($deposits as $d)
            <tr><td>{{ $d->scanned_at->format('d/m/Y H:i') }}</td><td>{{ $d->client->public_id }} · {{ $d->client->prenoms }} {{ $d->client->nom }}</td><td>{{ $d->items->map(fn ($i) => $i->product.' ('.$i->quantity.')')->join(', ') }}</td></tr>
        @empty
            <tr><td colspan="3" style="color:var(--rp-muted)">Aucun dépôt depuis la dernière collecte.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $deposits->links() }}
</div>
@endsection
