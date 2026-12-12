<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Api\Dashboard;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Messages du formulaire de contact de la landing page (visiteurs sans compte). */
class ContactMessageController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = [
            'status' => $request->get('status', 'active'),
            'profile' => $request->get('profile', 'all'),
        ];
        $query = array_filter([
            'status' => $filters['status'] === 'active' ? null : $filters['status'],
            'profile' => $filters['profile'] === 'all' ? null : $filters['profile'],
            'mine' => $request->boolean('mine') ? 1 : null,
            'q' => $request->get('q'),
            'page' => $request->get('page'),
        ]);

        return view('contact-messages.index', $this->api->get('contact-messages', $query) + ['filters' => $filters]);
    }

    public function show(string $message)
    {
        return view('contact-messages.show', [
            'm' => $this->api->get("contact-messages/{$message}")['data'],
            'options' => $this->api->get('contact-messages/options')['data'],
        ]);
    }

    public function take(string $message)
    {
        $this->api->post("contact-messages/{$message}/take");
        app(Dashboard::class)->forgetBadges();

        return back()->with('status', 'Message pris en charge.');
    }

    /** Un seul formulaire : statut, administrateur chargé du message et note interne. */
    public function update(Request $request, string $message)
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,in_progress,done'],
            'admin_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:3000'],
        ]);
        $this->api->patch("contact-messages/{$message}", [
            'status' => $data['status'],
            'assigned_to' => isset($data['admin_id']) ? (int) $data['admin_id'] : null,
            'note' => $data['note'] ?? null,
        ]);
        app(Dashboard::class)->forgetBadges();

        return $data['status'] === 'done'
            ? redirect()->route('admin.contact-messages.index')->with('status', "Message {$message} traité.")
            : back()->with('status', 'Message mis à jour.');
    }
}
