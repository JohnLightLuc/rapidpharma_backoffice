<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Relecture des conseils et astuces des pharmacies, avant publication ou après un signalement. */
class ContentController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only('status', 'type', 'q', 'page'));
        $filters['status'] ??= 'all';

        return view('content.index', $this->api->get('articles', $filters) + ['status' => $filters['status'] === 'all' ? '' : $filters['status']]);
    }

    public function show(int $article)
    {
        return view('content.show', ['a' => $this->api->get("articles/{$article}")['data']]);
    }

    /** `updated_at` est celui de la version lue : l'API refuse si l'article a changé entre-temps. */
    public function decide(Request $request, int $article)
    {
        $a = $this->api->post("articles/{$article}/decision", array_filter($request->only('decision', 'reason', 'updated_at')))['data'];

        return redirect()->route('admin.content.index')->with('status', $a['status'] === 'published'
            ? "« {$a['title']} » est publié. La pharmacie est notifiée."
            : "« {$a['title']} » est retiré. La pharmacie reçoit le motif.");
    }
}
