<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Barre de recherche du haut : officines, clients et recherches, selon les modules du rôle. */
class GlobalSearchController extends Controller
{
    private const SOURCES = [
        'pharmas' => ['pharmacies', 'Officines', 'local_pharmacy'],
        'clients' => ['clients', 'Clients', 'group'],
        'searches' => ['searches', 'Recherches', 'manage_search'],
    ];

    public function __construct(private ApiClient $api) {}

    public function __invoke(Request $request)
    {
        $q = trim((string) $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $me = auth('admin')->user();
        $groups = [];
        if (mb_strlen($q) >= 2) {
            foreach (self::SOURCES as $module => [$path, $label, $icon]) {
                if ($me->canRead($module)) {
                    $result = $this->api->get($path, ['q' => $q]);
                    $groups[$module] = ['label' => $label, 'icon' => $icon, 'items' => array_slice($result['data'], 0, 8), 'total' => $result['meta']['total'] ?? count($result['data'])];
                }
            }
        }

        return view('search', ['q' => $q, 'groups' => $groups]);
    }
}
