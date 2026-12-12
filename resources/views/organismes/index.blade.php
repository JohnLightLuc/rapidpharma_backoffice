@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Assurances & bons')
@section('content')
@php($labels = ['new' => ['Ajouté par une app', 'warn'], 'dup' => ['Doublon probable', 'warn'], 'ok' => ['Validé', 'ok'], 'off' => ['Désactivé', 'mute'], 'merged' => ['Fusionné', 'mute'], 'rejected' => ['Rejeté', 'ko']])
@php($by = ['client' => 'un patient', 'pharmacy' => 'une pharmacie', 'admin' => "l'équipe"])
@if ($canWrite)
<form class="card actions" method="POST" action="{{ route('admin.organismes.store') }}" style="align-items:end">
    @csrf
    <div class="field" style="flex:1;min-width:220px"><label for="name">Nouvel organisme (enregistré en MAJUSCULES)</label><input class="input" id="name" name="name" minlength="2" maxlength="120" value="{{ old('name') }}" required style="text-transform:uppercase"></div>
    <div class="field"><label for="sigle">Sigle</label><input class="input" id="sigle" name="sigle" maxlength="20" value="{{ old('sigle') }}" style="width:120px"></div>
    <div class="field"><label for="type">Type</label><select class="input" id="type" name="type">@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach</select></div>
    <button class="btn btn-primary"><span class="ms">add</span>Ajouter au référentiel</button>
</form>
@endif
<div class="card">
    <div class="actions" style="justify-content:space-between;align-items:center;margin-bottom:12px">
        <nav class="actions" aria-label="Filtrer par état">
            @foreach (['' => 'Tous', 'to_review' => 'À contrôler ('.$counts['to_review'].')', 'ok' => 'Validés', 'off' => 'Désactivés', 'merged' => 'Fusionnés', 'rejected' => 'Rejetés'] as $value => $label)
                <a class="btn {{ (string) $status === (string) $value ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.organismes.index', array_filter(['status' => $value, 'type' => request('type'), 'q' => request('q')])) }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" class="actions" role="search">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <select class="input" name="type" style="width:auto;height:40px" aria-label="Type"><option value="">Tous les types</option>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
            <input class="input" style="width:200px;height:40px" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Nom ou sigle" aria-label="Nom ou sigle">
            <button class="btn btn-outline">Rechercher</button>
        </form>
    </div>
    <table class="table">
        <thead><tr><th>Nom</th><th>Type</th><th>Ajouté par</th><th>Pharmacies</th><th>Patients</th><th>Statut</th>@if ($canWrite)<th>Actions</th>@endif</tr></thead>
        <tbody>
        @forelse ($data as $x)
            @php([$l, $c] = $labels[$x['status']] ?? [$x['status'], 'mute'])
            <tr>
                <td><b>{{ $x['name'] }}</b>@if ($x['sigle']) <small>({{ $x['sigle'] }})</small>@endif</td>
                <td>{{ $types[$x['type']] ?? $x['type'] }}</td>
                <td>{{ $by[$x['declared_by']] ?? '—' }} · @jour($x['created_at'])</td>
                <td>{{ $x['pharmacies'] }}</td>
                <td>{{ $x['clients'] }}</td>
                <td><span class="pill pill-{{ $c }}">{{ $l }}</span>@if ($x['merged_into']) <small>dans {{ $x['merged_into'] }}</small>@endif</td>
                @if ($canWrite)
                <td>
                    @if (in_array($x['status'], ['new', 'dup', 'ok', 'off'], true))
                    <details>
                        <summary class="btn btn-outline">Gérer</summary>
                        <div style="display:flex;flex-direction:column;gap:8px;margin-top:8px;min-width:280px">
                            @if (in_array($x['status'], ['new', 'dup'], true))
                                <form method="POST" action="{{ route('admin.organismes.status', $x['id']) }}">@csrf<button name="status" value="ok" class="btn btn-primary">Valider</button></form>
                                <form method="POST" action="{{ route('admin.organismes.merge', $x['id']) }}" class="actions">@csrf
                                    <select class="input" name="target_id" style="width:180px" aria-label="Organisme à garder">@foreach ($targets as $t)@if ($t['id'] !== $x['id'])<option value="{{ $t['id'] }}">{{ $t['name'] }}</option>@endif @endforeach</select>
                                    <button class="btn btn-outline" onclick="return confirm('Fusionner {{ $x['name'] }} dans l\'organisme choisi ?')">Fusionner</button>
                                </form>
                                <form method="POST" action="{{ route('admin.organismes.reject', $x['id']) }}">@csrf<button class="btn btn-danger" onclick="return confirm('Rejeter {{ $x['name'] }} ? Il sera retiré des pharmacies et des patients.')">Rejeter</button></form>
                            @elseif ($x['status'] === 'ok')
                                <form method="POST" action="{{ route('admin.organismes.status', $x['id']) }}">@csrf<button name="status" value="off" class="btn btn-outline">Désactiver</button></form>
                            @else
                                <form method="POST" action="{{ route('admin.organismes.status', $x['id']) }}">@csrf<button name="status" value="ok" class="btn btn-outline">Réactiver</button></form>
                            @endif
                            <form method="POST" action="{{ route('admin.organismes.update', $x['id']) }}" class="actions" style="align-items:end">@csrf
                                <input class="input" name="name" value="{{ $x['name'] }}" minlength="2" maxlength="120" required style="width:160px;text-transform:uppercase" aria-label="Nom">
                                <input class="input" name="sigle" value="{{ $x['sigle'] }}" maxlength="20" style="width:80px" aria-label="Sigle">
                                <select class="input" name="type" style="width:auto" aria-label="Type">@foreach ($types as $k => $tl)<option value="{{ $k }}" @selected($x['type'] === $k)>{{ $tl }}</option>@endforeach</select>
                                <button class="btn btn-outline">Corriger</button>
                            </form>
                        </div>
                    </details>
                    @endif
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="7" style="color:var(--rp-muted)">Aucun organisme.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
