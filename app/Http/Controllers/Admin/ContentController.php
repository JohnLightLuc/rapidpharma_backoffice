<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function index(Request $request)
    {
        $st = $request->get('status', 'review');

        return view('content.index', ['articles' => Article::with('pharmacy')->where('status', $st)->latest()->paginate(20), 'status' => $st]);
    }

    public function moderate(Article $article, string $action)
    {
        $article->update(['status' => ['publish' => 'published', 'remove' => 'removed', 'restore' => 'published'][$action]]);
        AuditService::log('Contenu · '.$action, $article->title);

        return back();
    }
}
