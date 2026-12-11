@extends('layouts.auth')
@section('content')
<div style="display:flex;flex-direction:column;gap:16px;max-width:420px">
    <h1 style="margin:0;font-size:24px;color:var(--rp-green-900)">{{ $status === 404 ? 'Page introuvable' : 'Page indisponible' }}</h1>
    <p style="margin:0;color:var(--rp-muted)">{{ $message }}</p>
    <a class="btn btn-primary" style="align-self:flex-start" href="{{ $status === 404 ? route('admin.dashboard') : url()->full() }}">{{ $status === 404 ? 'Tableau de bord' : 'Réessayer' }}</a>
</div>
@endsection
