@extends('layouts.app')
@section('section', 'Configuration')
@section('title', 'Informations de l’entreprise')
@section('intro', 'Coordonnées, réseaux, liens des stores et des textes légaux que les applications patient et pharmacie affichent. Chaque modification est inscrite au journal.')
@section('content')
<form method="POST" action="{{ route('admin.company.update') }}" class="stack">
    @csrf @method('PUT')
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:16px;align-items:start">
        @foreach ($cards as [$title, $icon, $intro, $fields])
        <div class="card">
            <b style="font:600 16px var(--rp-font);display:flex;align-items:center;gap:8px"><span class="ms" style="color:var(--rp-green-700)">{{ $icon }}</span>{{ $title }}</b>
            <span class="muted" style="font-size:12.5px;line-height:1.5">{{ $intro }}</span>
            @foreach ($fields as $key => [$label, $type, $hint])
                @php($default = ($defaults[$key] ?? null) !== null && (string) $defaults[$key] !== (string) old($key, $values[$key]) ? $defaults[$key] : null)
                <label class="field">{{ $label }}
                    <input class="input" type="{{ $type }}" name="{{ $key }}" value="{{ old($key, $values[$key]) }}" @if (in_array($key, ['name', 'legal_name', 'email', 'terms_url', 'privacy_url', 'legal_url', 'terms_version'])) required @endif maxlength="255" @if ($type === 'url') placeholder="https://…" @endif @disabled(! $canWrite)>
                    @if ($hint || $default)<small class="faint" style="font-size:11.5px">{{ $hint }}{{ $hint && $default ? ' · ' : '' }}{{ $default ? 'par défaut '.$default : '' }}</small>@endif
                    @error($key)<span class="small" style="color:#A8322A">{{ $message }}</span>@enderror
                </label>
            @endforeach
        </div>
        @endforeach
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
        <span class="faint" style="font-size:12px">{{ $updated_at ? 'Dernière modification le '.fdate($updated_at, 'DD MMM YYYY · HH:mm') : 'Valeurs par défaut' }}. Lu par les applications : <code>GET /api/v1/public/company</code>.</span>
        @if ($canWrite)<button class="btn"><span class="ms">check</span>Enregistrer les informations</button>@endif
    </div>
</form>
@endsection
