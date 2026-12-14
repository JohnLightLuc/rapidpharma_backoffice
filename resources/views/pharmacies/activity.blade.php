@extends('layouts.app')
@section('section', 'Officines · Pharmacies')
@section('title', "Journal de l'équipe")
@section('intro', 'Actions des membres de l’officine '.$code.', les plus récentes d’abord.')
@section('back', route('admin.pharmacies.show', $code))
@section('back_label', 'Retour à la fiche')
@section('content')
<div class="tbl-wrap">
    @include('partials.list-bar', ['placeholder' => 'Action ou cible', 'meta' => $meta])
    <div class="tbl-scroll">
        <table class="tbl">
            <thead><tr><th>Date</th><th>Membre</th><th>Action</th><th>Cible</th><th>Appareil</th></tr></thead>
            <tbody>
            @forelse ($data as $x)
                <tr><td>{{ fdatetime($x['created_at']) }}</td><td>{{ $x['member'] ?? '—' }}</td><td><b>{{ $x['action'] }}</b></td><td>{{ $x['target'] ?? '—' }}</td><td>{{ $x['device'] === 'mobile' ? 'Mobile' : 'Web' }}</td></tr>
            @empty
                <tr><td colspan="5" class="tbl-empty">Aucune action.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager')
</div>
@endsection
