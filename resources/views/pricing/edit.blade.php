@extends('layouts.app')
@section('section', 'Finances')
@section('title', 'Tarification')
@section('content')
@php($r = $t['reservation'])
<form method="POST" action="{{ route('admin.pricing.update') }}" style="display:flex;flex-direction:column;gap:16px">
    @csrf @method('PUT')
    <div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
        <div class="field"><label for="search_price">Prix d'une recherche sans abonnement (F CFA)</label><input class="input" type="number" id="search_price" name="search_price" value="{{ old('search_price', $t['search_price']) }}" min="0" max="10000" required @disabled(! $canWrite)></div>
    </div>
    <fieldset class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;border:0">
        <legend style="font-weight:600">Mise de côté</legend>
        <label style="align-self:end"><input type="hidden" name="reservation[enabled]" value="0"><input type="checkbox" name="reservation[enabled]" value="1" @checked(old('reservation.enabled', $r['enabled'])) @disabled(! $canWrite)> Proposée aux patients</label>
        <div class="field"><label for="fee">Frais de réservation (montant fixe, F CFA)</label><input class="input" type="number" id="fee" name="reservation[fee]" value="{{ old('reservation.fee', $r['fee']) }}" min="0" max="10000" required @disabled(! $canWrite)></div>
        <div class="field"><label for="share">Part de la pharmacie (%)</label><input class="input" type="number" id="share" name="reservation[pharmacy_share]" value="{{ old('reservation.pharmacy_share', $r['pharmacy_share']) }}" min="0" max="100" required @disabled(! $canWrite)><small style="color:var(--rp-muted)">Le reste revient à RapidPharma.</small></div>
        <div class="field"><label for="hold">Délai de retrait (heures)</label><input class="input" type="number" id="hold" name="reservation[hold_hours]" value="{{ old('reservation.hold_hours', $r['hold_hours']) }}" min="1" max="48" required @disabled(! $canWrite)></div>
    </fieldset>
    <fieldset class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;border:0">
        <legend style="font-weight:600">Abonnements</legend>
        @foreach ($t['plans'] as $k => $p)
            <div class="field"><label for="plan-{{ $k }}">{{ $p['label'] }} · {{ $p['months'] }} mois (F CFA)</label><input class="input" type="number" id="plan-{{ $k }}" name="plans[{{ $k }}][price]" value="{{ old("plans.$k.price", $p['price']) }}" min="0" max="1000000" required @disabled(! $canWrite)></div>
        @endforeach
    </fieldset>
    <p style="margin:0;color:var(--rp-muted)">Une réservation ou un abonnement déjà payé garde son prix.</p>
    @if ($canWrite)<div class="actions"><button class="btn btn-primary">Enregistrer</button></div>@endif
</form>
@endsection
