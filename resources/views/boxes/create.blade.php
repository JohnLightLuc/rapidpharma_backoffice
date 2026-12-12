@extends('layouts.app')
@section('section', 'Officines · Box de collecte')
@section('title', 'Ajouter une box')
@section('content')
<form class="card" method="POST" action="{{ route('admin.boxes.store') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:16px;max-width:640px">
    @csrf
    <div class="field">
        <label for="pharmacy">1. Pharmacie <span style="color:var(--rp-red)">*</span></label>
        <select class="input" id="pharmacy" name="pharmacy" required>
            <option value="">Choisir une pharmacie sans box</option>
            @foreach ($pharmacies as $p)<option value="{{ $p['code'] }}" @selected(old('pharmacy') === $p['code'])>{{ $p['name'] }} · {{ $p['commune'] ?? $p['ville'] }}</option>@endforeach
        </select>
        <small style="color:var(--rp-muted)">La box prend l'adresse de la pharmacie. Le code et le QR code sont créés avec la box.</small>
    </div>
    <div class="field">
        <label for="photo">2. Photo de la box (facultatif, JPG, PNG ou WebP, 5 Mo au plus)</label>
        <input class="input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" style="padding-top:10px">
    </div>
    <div class="field">
        <label for="description">3. Description <span style="color:var(--rp-red)">*</span></label>
        <textarea class="input" id="description" name="description" required minlength="10" maxlength="500" placeholder="Emplacement exact dans la pharmacie, horaires d'accès…">{{ old('description') }}</textarea>
    </div>
    <div class="field">
        <label for="capacity">4. Capacité en dépôts (facultatif)</label>
        <input class="input" type="number" id="capacity" name="capacity" min="1" max="1000" value="{{ old('capacity') }}" placeholder="{{ config('rapidpharma.box.capacity') }}" style="width:160px">
    </div>
    <div class="actions"><a class="btn btn-outline" href="{{ route('admin.boxes.index') }}">Annuler</a><button class="btn btn-primary">Créer la box</button></div>
</form>
@endsection
