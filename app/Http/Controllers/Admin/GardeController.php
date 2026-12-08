<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GardePlanning;
use App\Models\Pharmacy;
use App\Services\AuditService;
use Illuminate\Http\Request;

class GardeController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->get('month', now()->addMonth()->format('Y-m'));

        return view('garde.index', [
            'month' => $month,
            'planning' => GardePlanning::firstOrNew(['month' => $month], ['weeks' => [[], [], [], [], []]]),
            'pharmacies' => Pharmacy::where('status', 'active')->orderBy('commune')->get(),
        ]);
    }

    public function save(Request $request, string $month)
    {
        $data = $request->validate(['weeks' => ['required', 'array'], 'weeks.*' => ['array'], 'weeks.*.*' => ['exists:pharmacies,id']]);
        GardePlanning::updateOrCreate(['month' => $month], ['weeks' => $data['weeks']]);

        return back()->with('status', 'Planning enregistré (brouillon).');
    }

    public function publish(string $month)
    {
        $p = GardePlanning::where('month', $month)->firstOrFail();
        $p->update(['status' => 'published', 'published_at' => now()]);
        AuditService::log('Garde publiée', $month);

        return back()->with('status', 'Planning publié : visible dans les applications.');
    }
}
