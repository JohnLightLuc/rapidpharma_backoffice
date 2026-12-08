<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PharmacyController extends Controller
{
    public function index(Request $request)
    {
        $q = Pharmacy::query()->whereNotIn('status', ['pending', 'more', 'rejected'])->with('box');
        if ($s = $request->get('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('commune', 'like', "%$s%")->orWhere('code', 'like', "%$s%"));
        }
        if ($st = $request->get('status')) {
            $q->where('status', $st);
        }

        return view('pharmacies.index', ['pharmacies' => $q->orderBy('name')->paginate(25)->withQueryString()]);
    }

    public function show(Pharmacy $pharmacy)
    {
        return view('pharmacies.show', [
            'p' => $pharmacy->load('users', 'organismes', 'box'),
            'stats' => [
                'responses' => $pharmacy->responses()->count(),
                'avg_seconds' => (int) $pharmacy->responses()->avg('answer_seconds'),
            ],
        ]);
    }

    public function status(Request $request, Pharmacy $pharmacy)
    {
        $data = $request->validate(['status' => ['required', 'in:active,suspended,removed'], 'reason' => ['nullable', 'string', 'max:500']]);
        $pharmacy->update(['status' => $data['status'], 'unanswered_streak' => $data['status'] === 'active' ? 0 : $pharmacy->unanswered_streak]);
        AuditService::log('Officine · '.$data['status'], $pharmacy->name, ['reason' => $data['reason'] ?? null]);

        return back()->with('status', 'Statut mis à jour.');
    }
}
