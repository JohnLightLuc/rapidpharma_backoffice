@extends('layouts.app')
@section('section', 'Officines · Box de collecte')
@section('title', 'Ajouter une box')
@section('content')
<form class="card" method="POST" action="{{ route('admin.boxes.store') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:16px;max-width:640px">
    @csrf
    <div class="field">
        <label>1. Pharmacie <span style="color:var(--rp-red)">*</span></label>
        <select class="input" name="pharmacy_id" required>
            <option value="">Choisir une officine sans box</option>
            @foreach ($pharmacies as $p)<option value="{{ $p->id }}" @selected(old('pharmacy_id') == $p->id)>{{ $p->name }} · {{ $p->commune }}</option>@endforeach
        </select>
        <small style="color:var(--rp-muted)">La box prend automatiquement l'adresse de la pharmacie. Code et QR code sont générés à la création.</small>
    </div>
    <div class="field">
        <label>2. Photo de la box (facultatif)</label>
        <input class="input" type="file" name="photo" accept="image/*" style="padding-top:10px">
    </div>
    <div class="field">
        <label>3. Description <span style="color:var(--rp-red)">*</span></label>
        <textarea class="input" name="description" required minlength="10" placeholder="Emplacement exact dans l'officine, horaires d'accès…">{{ old('description') }}</textarea>
    </div>
    <div class="actions"><a class="btn btn-outline" href="{{ route('admin.boxes.index') }}">Annuler</a><button class="btn btn-primary">Créer la box</button></div>
</form>
@endsection
