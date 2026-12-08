<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Search;
use App\Services\WalletService;
use Illuminate\Http\Request;
use RuntimeException;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = Search::with('client', 'code.pharmacy')->withCount('responses');
        if ($st = $request->get('status')) {
            $q->where('status', $st);
        }

        return view('searches.index', ['searches' => $q->latest()->paginate(30)->withQueryString()]);
    }

    public function show(Search $search)
    {
        return view('searches.show', ['s' => $search->load('client', 'code.pharmacy', 'responses.pharmacy', 'reservation')]);
    }

    public function recredit(Search $search, WalletService $wallet)
    {
        try {
            $wallet->recreditSearch($search);
        } catch (RuntimeException $e) {
            return back()->withErrors(['recredit' => $e->getMessage()]);
        }

        return back()->with('status', '100 F recrédités au client.');
    }
}
