@extends('layouts.app')
@section('section', 'Patients')
@section('title', 'Santé')
@section('content')
@php
    $parts = [
        'reminders' => ['Rappels de traitement', 'alarm', ['active' => 'Traitements à heures fixes en cours']],
        'intakes' => ['Prises des 30 derniers jours', 'medication', ['total' => 'Prises prévues', 'taken' => 'Prises', 'skipped' => 'Ignorées', 'missed' => 'Non notées']],
        'appointments' => ['Rendez-vous · '.$label, 'event', ['total' => 'Rendez-vous', 'upcoming' => 'À venir', 'past' => 'Passés', 'cancelled' => 'Annulés']],
        'cabinet' => ['Armoire à pharmacie', 'medical_services', ['items' => 'Produits suivis', 'expired' => 'Périmés', 'within_30_days' => 'Périment sous 30 jours', 'within_90_days' => 'Périment entre 31 et 90 jours', 'valid' => 'Valides', 'no_date' => 'Sans date', 'alerted_this_month' => 'Alertes envoyées ce mois-ci']],
    ];
@endphp
<div class="actions" style="justify-content:space-between;align-items:center">
    <div class="grid-kpi" style="flex:1"><div class="kpi"><span class="l">Patients abonnés à l'espace santé</span><span class="v">{{ $h['subscribers'] }}</span></div></div>
    <span class="actions">
        <a class="btn btn-outline" href="{{ route('admin.sante.index', ['month' => $previous]) }}"><span class="ms">chevron_left</span>Mois précédent</a>
        <a class="btn btn-outline" href="{{ route('admin.sante.index', ['month' => $next]) }}">Mois suivant<span class="ms">chevron_right</span></a>
    </span>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px">
    @foreach ($parts as $key => [$title, $icon, $labels])
        @php($part = $h[$key])
        <div class="card">
            <h2 style="margin:0 0 12px;font-size:16px"><span class="ms" style="color:var(--rp-green-700)">{{ $icon }}</span> {{ $title }}</h2>
            @if ($part['masked'])
                <p style="margin:0;color:var(--rp-muted)">Trop peu de patients (moins de {{ $h['min_patients'] }}) : chiffres masqués pour préserver l'anonymat.</p>
            @else
                <table class="table"><tbody>
                    <tr><td>Patients concernés</td><td style="text-align:right">{{ $part['patients'] }}</td></tr>
                    @foreach ($labels as $field => $text)<tr><td>{{ $text }}</td><td style="text-align:right">{{ $part['figures'][$field] }}</td></tr>@endforeach
                    @if ($key === 'intakes')<tr><td><b>Observance</b></td><td style="text-align:right"><b>{{ $part['figures']['adherence'] === null ? '—' : $part['figures']['adherence'].' %' }}</b></td></tr>@endif
                </tbody></table>
            @endif
        </div>
    @endforeach
</div>
<p style="color:var(--rp-muted)">Chiffres agrégés et anonymes : aucun patient ni aucun nom de produit n'est consultable ici. Les patients sont prévenus automatiquement des péremptions.</p>
@endsection
