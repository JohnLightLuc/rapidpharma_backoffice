<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BoxCollection;
use App\Models\CollectionBox;
use App\Models\Pharmacy;
use App\Services\AuditService;
use Illuminate\Http\Request;

class BoxController extends Controller
{
    public function index(Request $request)
    {
        $boxes = CollectionBox::with('pharmacy')->get();

        return view('boxes.index', [
            'boxes' => $boxes,
            'markers' => $boxes->map(fn ($b) => [
                'code' => $b->code, 'name' => $b->pharmacy->name, 'lat' => (float) $b->pharmacy->lat, 'lng' => (float) $b->pharmacy->lng,
                'fill' => $b->fillPercent(), 'status' => $b->status, 'url' => route('admin.boxes.show', $b),
            ])->values(),
            'kpis' => [
                'total' => $boxes->count(),
                'active' => $boxes->where('status', 'active')->count(),
                'to_empty' => $boxes->filter->needsEmptying()->count(),
            ],
        ]);
    }

    public function create()
    {
        // Une seule box par pharmacie : seules les officines actives sans box sont proposées.
        return view('boxes.create', ['pharmacies' => Pharmacy::where('status', 'active')->doesntHave('box')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pharmacy_id' => ['required', 'exists:pharmacies,id', 'unique:collection_boxes,pharmacy_id'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'description' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        $pharmacy = Pharmacy::findOrFail($data['pharmacy_id']);
        $code = 'BX-'.substr($pharmacy->code, -4);

        $box = CollectionBox::create([
            'code' => $code,
            'pharmacy_id' => $pharmacy->id,
            'qr_payload' => 'RAPIDPHARMA-BOX-'.$code,
            'capacity' => config('rapidpharma.box.capacity'),
            'photo_path' => $request->file('photo')?->store('boxes', 'public'),
            'description' => $data['description'],
            'installed_at' => now(),
        ]);
        AuditService::log('Box créée', $code.' · '.$pharmacy->name);

        return redirect()->route('admin.boxes.show', $box)->with('status', 'Box '.$code.' créée.');
    }

    public function show(CollectionBox $box)
    {
        return view('boxes.show', [
            'box' => $box->load('pharmacy'),
            'deposits' => $box->deposits()->with('client', 'items')->latest('scanned_at')->paginate(15),
            'collections' => $box->collections()->latest('collected_at')->limit(10)->get(),
        ]);
    }

    public function toggle(CollectionBox $box)
    {
        $box->update(['status' => $box->status === 'active' ? 'inactive' : 'active']);
        AuditService::log('Box '.$box->status, $box->code);

        return back();
    }

    public function collect(CollectionBox $box)
    {
        BoxCollection::create(['collection_box_id' => $box->id, 'items' => $box->fill, 'collected_by_type' => 'admin', 'collected_by_id' => auth('admin')->id(), 'collected_at' => now()]);
        $box->update(['fill' => 0, 'last_collected_at' => now()]);
        AuditService::log('Box collectée', $box->code);

        return back()->with('status', 'Collecte enregistrée : niveau remis à 0 %.');
    }
}
