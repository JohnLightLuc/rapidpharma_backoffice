<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organisme;
use App\Services\AuditService;
use App\Services\OrganismeService;
use Illuminate\Http\Request;

class OrganismeController extends Controller
{
    public function __construct(private OrganismeService $service) {}

    public function index(Request $request)
    {
        $tab = $request->get('tab', 'all');
        $q = Organisme::withCount(['pharmacies', 'clients'])->orderBy('name');
        if ($tab === 'new') {
            $q->whereIn('status', ['new', 'dup']);
        } elseif ($tab !== 'all') {
            $q->where('type', $tab);
        }

        return view('organismes.index', ['organismes' => $q->get(), 'tab' => $tab, 'targets' => Organisme::where('status', 'ok')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:120'], 'type' => ['required', 'in:assurance,mutuelle,gestionnaire,bon']]);
        $o = $this->service->findOrDeclare($data['name'], $data['type'], 'admin', auth('admin')->id());
        $o->update(['status' => 'ok']);
        AuditService::log('Organisme ajouté', $o->name);

        return back()->with('status', $o->name.' ajouté au référentiel.');
    }

    public function approve(Organisme $organisme)
    {
        $organisme->update(['status' => 'ok']);
        AuditService::log('Organisme validé', $organisme->name);

        return back();
    }

    public function merge(Request $request, Organisme $organisme)
    {
        $target = Organisme::findOrFail($request->validate(['target_id' => ['required', 'exists:organismes,id']])['target_id']);
        $this->service->merge($organisme, $target);

        return back()->with('status', $organisme->name.' fusionné dans '.$target->name.'.');
    }

    public function reject(Organisme $organisme)
    {
        $organisme->update(['status' => 'rejected']);
        AuditService::log('Organisme rejeté', $organisme->name);

        return back();
    }
}
