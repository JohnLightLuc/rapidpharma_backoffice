@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Assurances & bons')
@section('content')
@if ($canWrite)
<form class="card actions" method="POST" action="{{ route('admin.organismes.store') }}" style="align-items:end">
    @csrf
    <div class="field" style="flex:1;min-width:220px"><label>Nouvel organisme (enregistré en MAJUSCULES)</label><input class="input" name="name" data-uppercase required style="text-transform:uppercase"></div>
    <div class="field"><label>Type</label><select class="input" name="type"><option value="assurance">Assurance</option><option value="mutuelle">Mutuelle</option><option value="gestionnaire">Gestionnaire</option><option value="bon">Bon de prise en charge</option></select></div>
    <button class="btn btn-primary"><span class="ms">add</span>Ajouter au référentiel</button>
</form>
@endif
<div class="card">
    <table class="table">
        <thead><tr><th>Nom</th><th>Type</th><th>Officines</th><th>Clients</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($organismes as $x)
            <tr><td><b>{{ $x->name }}</b></td><td>{{ ucfirst($x->type) }}</td><td>{{ $x->pharmacies_count }}</td><td>{{ $x->clients_count }}</td><td><span class="pill pill-{{ in_array($x->status, ['new','dup']) ? 'warn' : 'ok' }}">{{ $x->status === 'new' ? 'Nouveau' : ($x->status === 'dup' ? 'Doublon probable' : 'Référencé') }}</span></td><td>@if ($canWrite && in_array($x->status, ['new','dup']))<div class="actions"><form method="POST" action="{{ route('admin.organismes.approve', $x) }}">@csrf<button class="btn btn-outline">Valider</button></form><form method="POST" action="{{ route('admin.organismes.merge', $x) }}" class="actions">@csrf<select class="input" name="target_id" style="width:160px">@foreach ($targets as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select><button class="btn btn-outline">Fusionner</button></form></div>@endif</td></tr>
        @empty
            <tr><td colspan="6" style="color:var(--rp-muted)">Aucun élément.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if (method_exists($organismes, 'links')) {{ $organismes->links() }} @endif
</div>
@endsection
