@extends('layouts.app')
@section('section', 'Officines')
@section('title', 'Tour de garde · '.$month)
@section('content')
<form class="card" method="POST" action="{{ route('admin.garde.save', $month) }}" style="display:flex;flex-direction:column;gap:14px">
    @csrf
    @foreach ($planning->weeks as $w => $ids)
        <div class="field"><label>Semaine {{ $w + 1 }}</label>
            <select class="input" name="weeks[{{ $w }}][]" multiple size="5" style="height:auto" @disabled(! $canWrite)>
                @foreach ($pharmacies as $p)<option value="{{ $p->id }}" @selected(in_array($p->id, $ids))>{{ $p->commune }} · {{ $p->name }}</option>@endforeach
            </select>
        </div>
    @endforeach
    @if ($canWrite)<div class="actions"><button class="btn btn-outline">Enregistrer le brouillon</button></div>@endif
</form>
@if ($canWrite && $planning->exists)
<form method="POST" action="{{ route('admin.garde.publish', $month) }}">@csrf<button class="btn btn-primary">Publier dans les applications</button></form>
@endif
@endsection
