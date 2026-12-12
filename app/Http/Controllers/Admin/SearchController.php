<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Recherches des patients. L'ordonnance et la photo du bon ne sont jamais montrées. */
class SearchController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only('status', 'q', 'pharmacy', 'from', 'to', 'page'), fn ($v) => $v !== null && $v !== '');

        return view('searches.index', $this->api->get('searches', $filters) + ['status' => $filters['status'] ?? null]);
    }

    public function show(string $search)
    {
        return view('searches.show', ['s' => $this->api->get("searches/{$search}")['data']]);
    }

    public function recredit(string $search)
    {
        $s = $this->api->post("searches/{$search}/recredit")['data'];

        return back()->with('status', "{$s['cost']} F recrédités au patient. Il est notifié.");
    }
}
