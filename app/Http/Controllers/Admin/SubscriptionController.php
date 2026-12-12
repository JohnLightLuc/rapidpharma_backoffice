<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Abonnements des patients, en lecture seule : le patient souscrit depuis l'application. */
class SubscriptionController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->only('status', 'plan', 'page'));

        return view('subscriptions.index', $this->api->get('subscriptions', $filters) + ['status' => $filters['status'] ?? null]);
    }
}
