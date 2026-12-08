@extends('layouts.app')
@section('section', 'Officines · Inscriptions')
@section('title', $p->name)
@section('content')
<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
    <div><small>Titulaire</small><br><b>{{ $p->titulaire }}</b> · {{ $p->titulaire_ordre }}</div>
    <div><small>Agrément</small><br>{{ $p->agrement }}</div>
    <div><small>Adresse</small><br>{{ $p->fullAddress() }}</div>
    <div><small>Contact</small><br>{{ $p->phone }} · {{ $p->email }}</div>
</div>
<div class="card"><h2 style="margin:0 0 12px;font-size:16px">Documents</h2>
    <table class="table">@foreach ($p->documents as $d)<tr><td>{{ ucfirst(str_replace('_', ' ', $d->type)) }}</td><td><a href="{{ asset('storage/'.$d->path) }}" target="_blank">Ouvrir</a></td><td><span class="pill pill-{{ ['ok' => 'ok', 'ko' => 'ko', 'pending' => 'warn'][$d->check] }}">{{ ['ok' => 'Conforme', 'ko' => 'Non conforme', 'pending' => 'À vérifier'][$d->check] }}</span></td></tr>@endforeach</table>
</div>
@if ($canWrite)
<form class="card" method="POST" action="{{ route('admin.kyc.decide', $p) }}" style="display:flex;flex-direction:column;gap:12px">@csrf
    <div class="field"><label>Motif (obligatoire pour un complément ou un refus)</label><textarea class="input" name="reason"></textarea></div>
    <div class="actions"><button name="decision" value="approve" class="btn btn-primary">Valider l'officine</button><button name="decision" value="more" class="btn btn-outline">Demander un complément</button><button name="decision" value="reject" class="btn btn-danger">Refuser</button></div>
</form>
@endif
@endsection
