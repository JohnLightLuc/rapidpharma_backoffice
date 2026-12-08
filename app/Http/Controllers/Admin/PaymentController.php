<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $q = Payment::with('client');
        foreach (['method', 'status', 'purpose'] as $f) {
            if ($v = $request->get($f)) {
                $q->where($f, $v);
            }
        }

        return view('payments.index', ['payments' => $q->latest()->paginate(30)->withQueryString()]);
    }
}
