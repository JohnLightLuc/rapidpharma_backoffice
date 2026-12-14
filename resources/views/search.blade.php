@extends('layouts.app')
@section('section', 'Recherche')
@section('title', 'Résultats de la recherche')
@section('intro', $q === '' ? 'Saisissez au moins deux caractères dans la barre de recherche : nom, code d\'officine, téléphone ou référence.' : 'Résultats pour « '.$q.' » dans les modules auxquels votre rôle donne accès.')
@section('content')
@if (mb_strlen($q) >= 2)
    @forelse ($groups as $module => $g)
        <div class="card">
            <div class="card-h"><span class="card-t"><span class="ms" style="vertical-align:-4px;color:var(--rp-green-700);margin-right:6px">{{ $g['icon'] }}</span>{{ $g['label'] }}</span><span class="small muted">{{ $g['total'] }} résultat{{ $g['total'] > 1 ? 's' : '' }}</span></div>
            @forelse ($g['items'] as $x)
                @php([$url, $t, $s] = match ($module) {
                    'pharmas' => [route('admin.pharmacies.show', $x['code']), $x['name'], $x['code'].' · '.($x['quartier'] ?? $x['commune'] ?? '')],
                    'clients' => [route('admin.clients.show', $x['id']), $x['name'] ?: $x['id'], $x['id'].' · '.($x['phone'] ?? '')],
                    'searches' => [route('admin.searches.show', $x['ref']), $x['ref'], ($x['client']['id'] ?? '').' · '.($x['zone'] ?? '')],
                })
                <a class="todo" href="{{ $url }}"><span class="ico ico-lg"><span class="ms">{{ $g['icon'] }}</span></span><span><b>{{ $t }}</b><small>{{ $s }}</small></span><span class="ms">chevron_right</span></a>
            @empty
                <span class="small muted">Aucun résultat.</span>
            @endforelse
            @if ($g['total'] > count($g['items']))
                <a class="link" href="{{ route(['pharmas' => 'admin.pharmacies.index', 'clients' => 'admin.clients.index', 'searches' => 'admin.searches.index'][$module], ['q' => $q]) }}">Voir les {{ $g['total'] }} résultats<span class="ms" style="font-size:18px">arrow_forward</span></a>
            @endif
        </div>
    @empty
        <div class="card"><div class="empty"><span class="ms">search_off</span><b>Aucun module consultable</b><span>Votre rôle ne donne pas accès aux officines, clients ou recherches.</span></div></div>
    @endforelse
@endif
@endsection
