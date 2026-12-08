@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Tarification')
@section('content')
<form method="POST" action="{{ route('admin.pricing.update') }}" style="display:flex;flex-direction:column;gap:16px">
    @csrf @method('PUT')
    <div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
        <div class="field"><label>Prix d'une recherche (F CFA)</label><input class="input" type="number" name="search_price" value="{{ $searchPrice }}" min="0" @disabled(! $canWrite)></div>
        <div class="field"><label>Frais de réservation (montant fixe, F CFA)</label><input class="input" type="number" name="reservation[fee]" value="{{ $reservation['fee'] }}" min="0" @disabled(! $canWrite)><small style="color:var(--rp-muted)">Non remboursable · {{ $reservation['pharmacy_share'] }} % pharmacie / {{ 100 - $reservation['pharmacy_share'] }} % RapidPharma</small></div>
        <div class="field"><label>Délai de retrait (heures)</label><input class="input" type="number" name="reservation[hold_hours]" value="{{ $reservation['hold_hours'] }}" min="1" max="48" @disabled(! $canWrite)></div>
    </div>
    <div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
        @foreach ($plans as $k => $p)
            <div class="field"><label>Abonnement {{ $p['label'] }} (F CFA)</label><input class="input" type="number" name="plans[{{ $k }}][price]" value="{{ $p['price'] }}" min="0" @disabled(! $canWrite)></div>
        @endforeach
    </div>
    @if ($canWrite)<div class="actions"><button class="btn btn-primary">Enregistrer</button></div>@endif
</form>
@endsection
