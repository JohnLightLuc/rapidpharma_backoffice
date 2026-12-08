@extends('layouts.app')
@section('section', 'Officines · Pharmacies')
@section('title', $p->name)
@section('content')
<div class="grid-kpi">
    <div class="kpi"><span class="l">Statut</span><span>@include('partials.status', ['status' => $p->status])</span></div>
    <div class="kpi"><span class="l">Réponses envoyées</span><span class="v">{{ $stats['responses'] }}</span></div>
    <div class="kpi"><span class="l">Temps moyen de réponse</span><span class="v">{{ gmdate('i:s', $stats['avg_seconds']) }}</span></div>
    <div class="kpi"><span class="l">Recherches ignorées d'affilée</span><span class="v">{{ $p->unanswered_streak }}</span></div>
</div>
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px">
    <div><small>Adresse</small><br>{{ $p->fullAddress() }}</div>
    <div><small>Titulaire</small><br>{{ $p->titulaire }}</div>
    <div><small>Box de collecte</small><br>@if ($p->box)<a href="{{ route('admin.boxes.show', $p->box) }}">{{ $p->box->code }}</a> · {{ $p->box->fillPercent() }} %@else — @endif</div>
    <div><small>Prises en charge acceptées</small><br>{{ $p->organismes->pluck('name')->join(', ') ?: '—' }}</div>
</div>
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Équipe (comptes web et mobile liés)</h2>
    <table class="table">@foreach ($p->users as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->phone }}</td><td>{{ ucfirst($u->role) }}</td><td>{{ implode(', ', $u->rights) }}</td></tr>@endforeach</table>
</div>
@if ($canWrite)
<form method="POST" action="{{ route('admin.pharmacies.status', $p) }}" class="card actions" style="align-items:end">@csrf
    <div class="field" style="flex:1"><label>Motif</label><input class="input" name="reason"></div>
    @if ($p->status === 'active')<button name="status" value="suspended" class="btn btn-danger">Suspendre</button>@else<button name="status" value="active" class="btn btn-primary">Réactiver</button>@endif
    <button name="status" value="removed" class="btn btn-outline" onclick="return confirm('Retirer définitivement cette officine du réseau ?')">Retirer du réseau</button>
</form>
@endif
@endsection
