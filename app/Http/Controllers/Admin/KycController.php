<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Services\AuditService;
use Illuminate\Http\Request;

class KycController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');

        return view('kyc.index', [
            'pharmacies' => Pharmacy::where('status', $status)->latest()->paginate(20),
            'status' => $status,
            'counts' => Pharmacy::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Pharmacy $pharmacy)
    {
        return view('kyc.show', ['p' => $pharmacy->load('documents')]);
    }

    public function decide(Request $request, Pharmacy $pharmacy)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,more,reject'],
            'reason' => ['required_unless:decision,approve', 'nullable', 'string', 'max:500'],
        ]);

        // Validation impossible tant qu'un document n'est pas conforme.
        if ($data['decision'] === 'approve' && $pharmacy->documents()->where('check', '!=', 'ok')->exists()) {
            return back()->withErrors(['decision' => 'Tous les documents doivent être vérifiés conformes.']);
        }

        $pharmacy->update([
            'status' => ['approve' => 'active', 'more' => 'more', 'reject' => 'rejected'][$data['decision']],
            'validated_at' => $data['decision'] === 'approve' ? now() : null,
        ]);
        AuditService::log('KYC · '.$data['decision'], $pharmacy->name, ['reason' => $data['reason'] ?? null]);

        return redirect()->route('admin.kyc.index')->with('status', 'Décision enregistrée pour '.$pharmacy->name.'.');
    }
}
