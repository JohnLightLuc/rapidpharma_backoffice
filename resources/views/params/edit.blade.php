@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Paramètres de recherche')
@section('content')
<form class="card" method="POST" action="{{ route('admin.params.update') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;align-items:end">
    @csrf @method('PUT')
    @foreach (['radius_default' => 'Rayon par défaut (km)', 'radius_max' => 'Rayon maximum (km)', 'response_timeout' => 'Délai de réponse officine (min)', 'code_validity_hours' => 'Validité d\'un code de recherche (h)', 'unanswered_suspend_after' => 'Suspension après N recherches ignorées'] as $k => $l)
        <div class="field"><label>{{ $l }}</label><input class="input" type="number" step="any" name="{{ $k }}" value="{{ $p[$k] }}" @disabled(! $canWrite)></div>
    @endforeach
    @if ($canWrite)<button class="btn btn-primary">Enregistrer</button>@endif
</form>
@endsection
