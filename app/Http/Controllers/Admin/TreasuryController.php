<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\WalletTransaction;

class TreasuryController extends Controller
{
    public function index()
    {
        $from = now()->startOfMonth();
        $fees = Reservation::where('paid_at', '>=', $from);

        return view('treasury.index', [
            'searches' => -WalletTransaction::where('type', 'search')->where('created_at', '>=', $from)->sum('amount'),
            'subscriptions' => Payment::where('purpose', 'subscription')->where('status', 'success')->where('created_at', '>=', $from)->sum('amount'),
            'feesTotal' => (clone $fees)->sum('fee'),
            'feesPharmacy' => (clone $fees)->sum('fee_pharmacy'),
            'feesPlatform' => (clone $fees)->sum('fee_platform'),
            'recredits' => WalletTransaction::where('type', 'recredit')->where('created_at', '>=', $from)->sum('amount'),
            'byPharmacy' => Reservation::where('paid_at', '>=', $from)->selectRaw('pharmacy_id, count(*) n, sum(fee_pharmacy) due')->groupBy('pharmacy_id')->with('pharmacy')->get(),
        ]);
    }
}
