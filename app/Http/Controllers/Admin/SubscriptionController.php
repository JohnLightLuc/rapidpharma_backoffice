<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;

class SubscriptionController extends Controller
{
    public function index()
    {
        return view('subscriptions.index', [
            'subs' => Subscription::with('client')->latest()->paginate(30),
            'byPlan' => Subscription::where('status', 'active')->selectRaw('plan, count(*) c, sum(price) total')->groupBy('plan')->get(),
            'plans' => config('rapidpharma.plans'),
        ]);
    }
}
