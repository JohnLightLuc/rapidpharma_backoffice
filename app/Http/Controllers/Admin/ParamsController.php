<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ParamsController extends Controller
{
    private array $defaults = [
        'radius_default' => 3, 'radius_max' => 10, 'response_timeout' => 30,
        'code_validity_hours' => 24, 'unanswered_suspend_after' => 5,
    ];

    public function edit()
    {
        return view('params.edit', ['p' => array_merge($this->defaults, Setting::get('search_params', []))]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'radius_default' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'radius_max' => ['required', 'numeric', 'gte:radius_default', 'max:30'],
            'response_timeout' => ['required', 'integer', 'min:5', 'max:240'],
            'code_validity_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'unanswered_suspend_after' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        Setting::put('search_params', $data, auth('admin')->id());
        AuditService::log('Paramètres de recherche modifiés', null, $data);

        return back()->with('status', 'Paramètres enregistrés.');
    }
}
