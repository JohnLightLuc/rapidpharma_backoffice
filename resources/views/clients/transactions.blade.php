@extends('layouts.app')
@section('section', 'Patients · Clients')
@section('title', 'Porte-monnaie · '.$id)
@section('content')
<p><a href="{{ route('admin.clients.show', $id) }}"><span class="ms" style="font-size:16px">arrow_back</span> Retour à la fiche</a></p>
<div class="card">
    @include('clients.transactions-table', ['rows' => $data])
    @include('partials.pager')
</div>
@endsection
