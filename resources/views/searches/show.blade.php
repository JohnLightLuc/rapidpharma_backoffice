@extends('layouts.app')
@section('section', 'Patients · Recherches')
@section('title', $s['ref'])
@section('content')
@php
    $states = ['new' => 'Pas encore vue', 'seen' => 'Vue, sans réponse', 'answered' => 'A répondu', 'ignored' => 'Ignorée', 'expired' => 'Délai dépassé'];
    $kinds = ['all' => 'Tout disponible', 'partial' => 'Partiel', 'none' => 'Rien de disponible'];
    $reservations = ['to_confirm' => 'À confirmer', 'to_pickup' => 'À retirer', 'picked' => 'Retirée', 'expired' => 'Non retirée', 'refused' => 'Refusée', 'refunded' => 'Recréditée'];
@endphp
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
    <div><small>Patient</small><br>@if (auth('admin')->user()->canRead('clients'))<a href="{{ route('admin.clients.show', $s['client']['id']) }}">{{ $s['client']['id'] }}</a>@else{{ $s['client']['id'] }}@endif · {{ $s['client']['name'] }}</div>
    <div><small>Code émis par</small><br>{{ $s['issuer']['name'] ?? '—' }}</div>
    <div><small>Mode</small><br>{{ ucfirst($s['mode']) }} · rayon {{ $s['radius_km'] }} km @if ($s['zone'])· {{ $s['zone'] }}@endif</div>
    <div><small>Statut</small><br>@include('partials.status', ['status' => $s['status']]) @if ($s['stop_reason'])<small>{{ $s['stop_reason'] }}</small>@endif</div>
    <div><small>Lancée le · fin</small><br>@jourheure($s['created_at']) · @jourheure($s['ended_at'] ?? $s['closes_at'])</div>
    <div><small>Coût</small><br>{{ $s['cost'] }} F</div>
    <div><small>Prise en charge</small><br>@if ($s['coverage']){{ ucfirst($s['coverage']['kind']) }} · {{ $s['coverage']['organisme'] ?? '—' }}@if ($s['coverage']['voucher_number']) · bon n° {{ $s['coverage']['voucher_number'] }}@endif @else Aucune @endif</div>
    <div><small>Ordonnance ou photo</small><br>{{ $s['has_media'] ? 'Jointe (non affichée)' : ($s['media_purged_at'] ? 'Effacée' : 'Aucune') }}</div>
</div>
@if ($s['products'])
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Produits demandés</h2>
    <p style="margin:0">{{ collect($s['products'])->map(fn ($p) => $p['n'].(isset($p['q']) ? ' × '.$p['q'] : ''))->join(' · ') }}</p>
</div>
@endif
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Pharmacies sollicitées</h2>
    <table class="table">
        <thead><tr><th>Pharmacie</th><th>Distance</th><th>État</th><th>Réponse</th><th>Délai</th></tr></thead>
        <tbody>
        @forelse ($s['pharmacies'] as $p)
            <tr>
                <td>{{ $p['name'] }} <small>{{ $p['code'] }}</small></td>
                <td>{{ number_format($p['distance_km'], 1, ',', ' ') }} km</td>
                <td>{{ $states[$p['state']] ?? $p['state'] }}</td>
                <td>@if ($r = $p['response']){{ $kinds[$r['kind']] ?? $r['kind'] }}@if ($r['lines'])<br><small>{{ collect($r['lines'])->map(fn ($l) => $l['n'].' × '.$l['q'].($l['available'] ? ' · '.number_format($l['unit_price'], 0, ',', ' ').' F' : ' · indisponible').(! empty($l['equivalent']) ? ' (équivalent : '.$l['equivalent'].')' : ''))->join(' ; ') }}</small>@endif @else — @endif</td>
                <td>{{ $p['response'] ? gmdate('i:s', $p['response']['answer_seconds']) : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:var(--rp-muted)">Aucune pharmacie sollicitée.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($s['reservations'])
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Mises de côté</h2>
    <table class="table"><tbody>@foreach ($s['reservations'] as $r)<tr><td>{{ $r['pharmacy'] }}</td><td>@jourheure($r['created_at'])</td><td>{{ $reservations[$r['status']] ?? $r['status'] }}</td></tr>@endforeach</tbody></table>
</div>
@endif
@if ($canWrite && $s['can_recredit'])
<form method="POST" action="{{ route('admin.searches.recredit', $s['ref']) }}" onsubmit="return confirm('Recréditer {{ $s['cost'] }} F au patient ?')">@csrf<button class="btn btn-primary"><span class="ms">replay</span>Recréditer {{ $s['cost'] }} F</button></form>
@endif
@endsection
