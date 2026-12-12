<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Tickets des patients et des pharmacies. Chaque action renvoie le ticket à jour. */
class TicketController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $filters = [
            'status' => $request->get('status', 'active'),
            'origin' => $request->get('origin', 'all'),
        ];
        $query = array_filter([
            'status' => $filters['status'] === 'active' ? null : $filters['status'],
            'origin' => $filters['origin'] === 'all' ? null : $filters['origin'],
            'mine' => $request->boolean('mine') ? 1 : null,
            'q' => $request->get('q'),
            'page' => $request->get('page'),
        ]);

        return view('tickets.index', $this->api->get('tickets', $query) + ['filters' => $filters]);
    }

    public function show(string $ticket)
    {
        return view('tickets.show', [
            't' => $this->api->get("tickets/{$ticket}")['data'],
            'options' => $this->api->get('tickets/options')['data'],
        ]);
    }

    public function take(string $ticket)
    {
        $this->api->post("tickets/{$ticket}/take");

        return back()->with('status', 'Ticket pris en charge.');
    }

    public function assign(Request $request, string $ticket)
    {
        $id = $request->input('admin_id');
        $this->api->patch("tickets/{$ticket}", ['assigned_to' => $id ? (int) $id : null]);

        return back()->with('status', $id ? 'Ticket assigné.' : 'Assignation retirée.');
    }

    public function status(Request $request, string $ticket)
    {
        $this->api->patch("tickets/{$ticket}", $request->only('status'));

        return back()->with('status', 'Statut mis à jour.');
    }

    public function priority(Request $request, string $ticket)
    {
        $this->api->patch("tickets/{$ticket}", $request->only('priority'));

        return back()->with('status', 'Priorité mise à jour.');
    }

    public function reply(Request $request, string $ticket)
    {
        $internal = $request->boolean('internal');
        $this->api->post("tickets/{$ticket}/messages", ['body' => $request->input('body'), 'internal' => $internal]);

        return back()->with('status', $internal ? 'Note interne ajoutée.' : 'Réponse envoyée au demandeur.');
    }

    public function recredit(string $ticket)
    {
        $this->api->post("tickets/{$ticket}/recredit");

        return back()->with('status', 'Recherche recréditée. Le patient est notifié.');
    }

    public function close(Request $request, string $ticket)
    {
        $this->api->post("tickets/{$ticket}/close", array_filter($request->only('reason', 'message')));

        return redirect()->route('admin.tickets.index')->with('status', "Ticket {$ticket} clôturé.");
    }

    public function reopen(string $ticket)
    {
        $this->api->post("tickets/{$ticket}/reopen");

        return back()->with('status', 'Ticket rouvert.');
    }
}
