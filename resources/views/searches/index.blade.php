@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Recherches')
@section('content')
<div class="card">
    @include('partials.filters', ['tabs' => ['' => 'Toutes', 'diffusing' => 'En diffusion', 'answered' => 'Répondues', 'reserved' => 'Réservées', 'no_answer' => 'Sans réponse', 'recredited' => 'Recréditées', 'stopped' => 'Arrêtées'], 'placeholder' => 'Référence, ID ou téléphone du patient'])
    <form method="GET" class="actions" style="align-items:end;margin-bottom:12px">
        @foreach (['status', 'q'] as $keep)@if (request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
        <div class="field"><label for="pharmacy">Pharmacie sollicitée (code)</label><input class="input" id="pharmacy" name="pharmacy" maxlength="20" value="{{ request('pharmacy') }}" placeholder="OFF-0102"></div>
        <div class="field"><label for="from">Du</label><input class="input" type="date" id="from" name="from" value="{{ request('from') }}"></div>
        <div class="field"><label for="to">Au</label><input class="input" type="date" id="to" name="to" value="{{ request('to') }}"></div>
        <button class="btn btn-outline">Filtrer</button>
    </form>
    <table class="table">
        <thead><tr><th>Réf.</th><th>Date</th><th>Patient</th><th>Code émis par</th><th>Mode</th><th>Zone</th><th>Pharmacies</th><th>Réponses</th><th>Coût</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse ($data as $x)
            <tr>
                <td><a href="{{ route('admin.searches.show', $x['ref']) }}">{{ $x['ref'] }}</a></td>
                <td>@jourheure($x['created_at'])</td>
                <td>{{ $x['client']['id'] }}</td>
                <td>{{ $x['issuer']['name'] ?? '—' }}</td>
                <td>{{ ucfirst($x['mode']) }}</td>
                <td>{{ $x['zone'] ?? '—' }}</td>
                <td>{{ $x['pharmacies'] }}</td>
                <td>{{ $x['responses'] }}</td>
                <td>{{ $x['cost'] }} F</td>
                <td>@include('partials.status', ['status' => $x['status']])</td>
            </tr>
        @empty
            <tr><td colspan="10" style="color:var(--rp-muted)">Aucune recherche.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pager')
</div>
@endsection
