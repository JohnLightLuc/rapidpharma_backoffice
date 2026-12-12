@extends('layouts.app')
@section('section', 'Patients · Clients')
@section('title', ($c['name'] ?: 'Patient').' · '.$c['id'])
@section('content')
<div class="grid-kpi">
    <div class="kpi"><span class="l">Porte-monnaie</span><span class="v">{{ number_format($c['wallet'], 0, ',', ' ') }} F</span></div>
    <div class="kpi"><span class="l">Abonnement</span><span class="v" style="font-size:16px">@if ($c['subscription']){{ ucfirst($c['subscription']['plan']) }} · jusqu'au @jour($c['subscription']['ends_at'])@else Aucun @endif</span></div>
    <div class="kpi"><span class="l">Statut</span><span>@include('partials.status', ['status' => $c['status']])</span></div>
</div>
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
    <div><small>Téléphone</small><br>{{ $c['phone'] ?? '—' }}</div>
    <div><small>E-mail</small><br>{{ $c['email'] ?? '—' }}</div>
    <div><small>Date de naissance</small><br>@jour($c['birth_date'])</div>
    <div><small>Inscrit le · dernière connexion</small><br>@jour($c['created_at']) · @jourheure($c['last_login_at'])</div>
    <div><small>Assurances / mutuelles</small><br>{{ collect($c['organismes'])->join(', ') ?: '—' }}</div>
</div>
@if ($canWrite && $c['status'] !== 'deleted')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
    <form class="card" method="POST" action="{{ route('admin.clients.credit', $c['id']) }}" style="display:flex;flex-direction:column;gap:10px">@csrf
        <b>Geste commercial</b>
        <div class="actions" style="align-items:end">
            <div class="field"><label for="amount">Montant (F)</label><input class="input" type="number" id="amount" name="amount" min="100" max="10000" step="100" value="{{ old('amount') }}" required></div>
            <div class="field" style="flex:1"><label for="credit-reason">Motif</label><input class="input" id="credit-reason" name="reason" maxlength="200" value="{{ old('reason') }}" required></div>
        </div>
        <small style="color:var(--rp-muted)">Pour une recherche, utilisez plutôt le recrédit de la recherche.</small>
        <div><button class="btn btn-primary">Créditer</button></div>
    </form>
    <form class="card" method="POST" action="{{ route('admin.clients.status', $c['id']) }}" style="display:flex;flex-direction:column;gap:10px">@csrf
        @if ($c['status'] === 'suspended')
            <b>Compte suspendu</b>
            <div><button name="status" value="active" class="btn btn-primary">Réactiver le compte</button></div>
        @else
            <div class="field"><label for="reason">Motif de la suspension</label><textarea class="input" id="reason" name="reason" maxlength="500" required></textarea></div>
            <div><button name="status" value="suspended" class="btn btn-danger" onclick="return confirm('Suspendre ce compte ? Le patient sera déconnecté.')">Suspendre le compte</button></div>
        @endif
    </form>
</div>
@endif
<div class="card">
    <div class="actions" style="justify-content:space-between;align-items:center;margin-bottom:12px"><h2 style="margin:0;font-size:16px">Mouvements du porte-monnaie</h2><a class="btn btn-outline" href="{{ route('admin.clients.transactions', $c['id']) }}">Tout l'historique</a></div>
    @include('clients.transactions-table', ['rows' => $c['transactions']])
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
    <div class="card"><h2 style="margin:0 0 12px;font-size:16px">Dernières recherches</h2>
        <table class="table"><tbody>
        @forelse ($c['searches'] as $s)<tr><td>@if (auth('admin')->user()->canRead('searches'))<a href="{{ route('admin.searches.show', $s['ref']) }}">{{ $s['ref'] }}</a>@else{{ $s['ref'] }}@endif</td><td>{{ ucfirst($s['mode']) }}</td><td>@jourheure($s['created_at'])</td><td>@include('partials.status', ['status' => $s['status']])</td></tr>
        @empty<tr><td style="color:var(--rp-muted)">Aucune recherche.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="card"><h2 style="margin:0 0 12px;font-size:16px">Derniers tickets</h2>
        <table class="table"><tbody>
        @forelse ($c['tickets'] as $t)<tr><td>@if (auth('admin')->user()->canRead('tickets'))<a href="{{ route('admin.tickets.show', $t['ref']) }}">{{ $t['ref'] }}</a>@else{{ $t['ref'] }}@endif</td><td>{{ $t['subject'] }}</td><td>@include('partials.status', ['status' => $t['status']])</td></tr>
        @empty<tr><td style="color:var(--rp-muted)">Aucun ticket.</td></tr>@endforelse
        </tbody></table>
    </div>
</div>
@endsection
