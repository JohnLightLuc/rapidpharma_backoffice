@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Paramètres de recherche')
@section('content')
<form class="card" method="POST" action="{{ route('admin.params.update') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;align-items:end">
    @csrf @method('PUT')
    @foreach ($fields as $k => [$label, $min, $max, $step])
        <div class="field"><label for="{{ $k }}">{{ $label }}</label><input class="input" type="number" id="{{ $k }}" name="{{ $k }}" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" required value="{{ old($k, $values[$k]) }}" @disabled(! $canWrite)><small style="color:var(--rp-muted)">Par défaut : {{ $defaults[$k] }}</small></div>
    @endforeach
    @if ($canWrite)<div><button class="btn btn-primary">Enregistrer</button></div>@endif
</form>
<p style="color:var(--rp-muted)">Dernière modification : @jourheure($updated_at). Chaque modification est inscrite au journal. Le prix d'une recherche se règle dans la tarification.</p>
@endsection
