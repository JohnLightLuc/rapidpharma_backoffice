@extends('layouts.app')
@section('section', 'Officines · Pharmacies')
@section('title', $p['name'])
@section('content')
<div class="grid-kpi">
    <div class="kpi"><span class="l">Statut</span><span>@include('partials.status', ['status' => $p['status']])</span></div>
    <div class="kpi"><span class="l">Requêtes reçues ({{ $stats['period_days'] }} j)</span><span class="v">{{ $stats['requests'] }}</span></div>
    <div class="kpi"><span class="l">Taux de réponse ({{ $stats['period_days'] }} j)</span><span class="v">{{ $stats['answer_rate'] === null ? '—' : $stats['answer_rate'].' %' }}</span></div>
    <div class="kpi"><span class="l">Temps moyen de réponse</span><span class="v">{{ $stats['avg_answer_seconds'] === null ? '—' : intdiv($stats['avg_answer_seconds'], 60).' min '.($stats['avg_answer_seconds'] % 60).' s' }}</span></div>
    <div class="kpi"><span class="l">Mises de côté retirées ({{ $stats['period_days'] }} j)</span><span class="v">{{ $stats['reservations_picked'] }}</span></div>
    <div class="kpi"><span class="l">Note ({{ $stats['reviews'] }} avis)</span><span class="v">{{ $stats['rating'] === null ? '—' : number_format($stats['rating'], 1, ',', ' ').' / 5' }}</span></div>
    <div class="kpi"><span class="l">Requêtes sans réponse de suite</span><span class="v">{{ $p['unanswered_streak'] }}</span></div>
</div>
@if ($p['review_note'])
<div class="flash err">Motif de la dernière décision : {{ $p['review_note'] }}</div>
@endif
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px">
    <div><small>Code</small><br>{{ $p['code'] }} · validée le @jour($p['validated_at'])</div>
    <div><small>Adresse</small><br>{{ collect([$p['address'], $p['landmark'], $p['quartier'], $p['commune'], $p['ville']])->filter()->join(', ') }}</div>
    <div><small>Contact</small><br>{{ collect([$p['phone'], $p['mobile'], $p['email']])->filter()->join(' · ') ?: '—' }}</div>
    <div><small>N° d'autorisation</small><br>{{ $p['agrement'] ?? '—' }}</div>
    <div><small>Box de collecte</small><br>{{ $p['box'] ?? '—' }}</div>
    <div><small>Garde</small><br>@if ($p['garde_until'])De garde jusqu'au @jourheure($p['garde_until'])@elseif ($p['next_garde'])Prochaine : @jourheure($p['next_garde'])@else Aucune garde prévue @endif</div>
    <div><small>Prises en charge acceptées</small><br>{{ collect($p['organismes'])->join(', ') ?: '—' }}</div>
</div>
<div class="card">
    <div class="actions" style="justify-content:space-between;align-items:center;margin-bottom:12px"><h2 style="margin:0;font-size:16px">Équipe (comptes web et mobile liés)</h2><a class="btn btn-outline" href="{{ route('admin.pharmacies.activity', $p['code']) }}">Journal de l'équipe</a></div>
    <table class="table">
        <thead><tr><th>Nom</th><th>Téléphone</th><th>Rôle</th><th>Dernière connexion</th></tr></thead>
        <tbody>
        @forelse ($p['team'] as $u)<tr><td>{{ $u['name'] }}</td><td>{{ $u['phone'] }}</td><td>{{ ucfirst($u['role']) }}</td><td>@jourheure($u['last_login_at'])</td></tr>
        @empty<tr><td colspan="4" style="color:var(--rp-muted)">Aucun compte.</td></tr>@endforelse
        </tbody>
    </table>
</div>
@if ($p['status'] === 'removed')
<p style="margin:0;color:var(--rp-muted)">Cette pharmacie est retirée du réseau. Pour revenir, elle doit refaire une inscription.</p>
@elseif ($canWrite)
<form method="POST" action="{{ route('admin.pharmacies.status', $p['code']) }}" class="card" style="display:flex;flex-direction:column;gap:12px">@csrf
    <div class="field"><label for="reason">Motif (obligatoire pour suspendre ou retirer, il sera montré à la pharmacie)</label><textarea class="input" id="reason" name="reason" maxlength="500">{{ old('reason') }}</textarea></div>
    <div class="actions">
        @if ($p['status'] !== 'active')<button name="status" value="active" class="btn btn-primary">Réactiver</button>@endif
        @if ($p['status'] !== 'suspended')<button name="status" value="suspended" class="btn btn-danger" onclick="return confirm('Suspendre cette pharmacie ? Elle ne recevra plus de requêtes.')">Suspendre</button>@endif
        <button name="status" value="removed" class="btn btn-outline" onclick="return confirm('Retirer définitivement cette pharmacie du réseau ?')">Retirer du réseau</button>
    </div>
</form>
@endif
@endsection
