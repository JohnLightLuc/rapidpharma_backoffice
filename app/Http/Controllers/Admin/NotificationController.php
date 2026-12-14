<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiException;
use App\Api\Notifications;
use App\Http\Controllers\Controller;

/** Cloche : ouvrir une notification la marque lue. */
class NotificationController extends Controller
{
    public function __construct(private Notifications $notifications) {}

    public function open(string $id)
    {
        try {
            return redirect()->to($this->notifications->open($id));
        } catch (ApiException $e) {
            return back()->withErrors(['notification' => $e->getMessage()]);
        }
    }

    public function readAll()
    {
        $this->notifications->readAll();

        return back()->with('status', 'Toutes les notifications sont lues.');
    }
}
