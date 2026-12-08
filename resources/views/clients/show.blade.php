@extends('layouts.app')
@section('section', 'Patients · Clients')
@section('title', $c->prenoms.' '.$c->nom.' · '.$c->public_id)
@section('content')
<div class="grid-kpi">
    <div class="kpi"><span class="l">Porte-monnaie</span><span class="v">{{ number_format($c->wallet, 0, ',', ' ') }} F</span></div>
    <div class="kpi"><span class="l">Abonnement</span><span class="v" style="font-size:16px">{{ $subscription ? ucfirst($subscription->plan).' · jusqu\'au '.$subscription->ends_at->format('d/m/Y') : 'Aucun' }}</span></div>
    <div class="kpi"><span class="l">Statut</span><span>@include('partials.status', ['status' => $c->status])</span></div>
</div>
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px">
    <div><small>Téléphone</small><br>{{ $c->phone }}</div>
    <div><small>Adresses</small><br>@foreach ($c->addresses as $a){{ $a->label ?? ucfirst($a->type) }} : {{ $a->line }}, {{ $a->commune }}@if ($a->is_default) <span class="pill pill-ok">Par défaut</span>@endif<br>@endforeach</div>
    <div><small>Assurances / mutuelles</small><br>{{ $c->organismes->pluck('name')->join(', ') ?: '—' }}</div>
</div>
@if ($canWrite)
<form class="card actions" method="POST" action="{{ route('admin.clients.credit', $c) }}" style="align-items:end">@csrf
    <div class="field"><label>Montant (F)</label><input class="input" type="number" name="amount" min="100" step="100" required></div>
    <div class="field" style="flex:1"><label>Motif</label><input class="input" name="reason" required></div>
    <button class="btn btn-primary">Créditer</button>
</form>
@endif
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Mouvements du porte-monnaie</h2>
    <table class="table">@foreach ($transactions as $t)<tr><td>{{ $t->created_at->format('d/m/Y H:i') }}</td><td>{{ $t->type }}</td><td>{{ $t->reference }}</td><td style="text-align:right;color:{{ $t->amount < 0 ? 'var(--rp-red)' : 'var(--rp-green-700)' }}">{{ $t->amount > 0 ? '+' : '' }}{{ $t->amount }} F</td></tr>@endforeach</table>
</div>
@endsection
