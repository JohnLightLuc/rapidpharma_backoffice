<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Search;
use App\Models\Ticket;
use App\Services\AuditService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use RuntimeException;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'active');
        $origin = $request->get('origin', 'all');
        $q = Ticket::with('assignee')->latest('updated_at');
        $status === 'active' ? $q->where('status', '!=', 'closed') : $q->where('status', $status);
        if ($origin !== 'all') {
            $q->where('origin', $origin);
        }
        if ($request->boolean('mine')) {
            $q->where('assigned_to', auth('admin')->id());
        }

        return view('tickets.index', [
            'tickets' => $q->paginate(30)->withQueryString(),
            'filters' => compact('status', 'origin'),
            'kpis' => [
                'new' => Ticket::where('status', 'new')->count(),
                'progress' => Ticket::whereIn('status', ['in_progress', 'waiting'])->count(),
                'unassigned' => Ticket::whereNull('assigned_to')->where('status', '!=', 'closed')->count(),
            ],
        ]);
    }

    public function show(Ticket $ticket)
    {
        return view('tickets.show', [
            't' => $ticket->load('messages.admin', 'assignee'),
            'requester' => $ticket->requester(),
            'admins' => Admin::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function take(Ticket $ticket)
    {
        return $this->assignTo($ticket, auth('admin')->user());
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $id = $request->validate(['admin_id' => ['nullable', 'exists:admins,id']])['admin_id'];

        return $this->assignTo($ticket, $id ? Admin::find($id) : null);
    }

    public function status(Request $request, Ticket $ticket)
    {
        $st = $request->validate(['status' => ['required', 'in:new,in_progress,waiting,solved']])['status'];
        $ticket->update(['status' => $st]);
        $this->system($ticket, 'Statut : '.Ticket::STATUSES[$st]);

        return back();
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:4000'], 'internal' => ['boolean']]);
        $internal = $request->boolean('internal');
        $ticket->messages()->create(['kind' => $internal ? 'note' : 'admin', 'admin_id' => auth('admin')->id(), 'body' => $data['body']]);

        $updates = ['assigned_to' => $ticket->assigned_to ?? auth('admin')->id()];
        if (! $internal) {
            $updates['status'] = 'waiting';
            $updates['first_response_at'] = $ticket->first_response_at ?? now();
            // TODO : notification push vers l'application du demandeur.
        } elseif ($ticket->status === 'new') {
            $updates['status'] = 'in_progress';
        }
        $ticket->update($updates);

        return back()->with('status', $internal ? 'Note interne ajoutée.' : 'Réponse envoyée au demandeur.');
    }

    public function recredit(Ticket $ticket, WalletService $wallet)
    {
        abort_unless($ticket->category === 'recredit', 422);
        $search = Search::where('ref', $ticket->linked_ref)->firstOrFail();
        try {
            $wallet->recreditSearch($search);
        } catch (RuntimeException $e) {
            return back()->withErrors(['recredit' => $e->getMessage()]);
        }
        $this->system($ticket, config('rapidpharma.search_price').' F recrédités sur le porte-monnaie du client');

        return back();
    }

    public function close(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['reason' => ['required', 'in:'.implode(',', Ticket::CLOSE_REASONS)], 'message' => ['nullable', 'string', 'max:2000']]);
        if (! empty($data['message'])) {
            $ticket->messages()->create(['kind' => 'admin', 'admin_id' => auth('admin')->id(), 'body' => $data['message']]);
        }
        $ticket->update(['status' => 'closed', 'close_reason' => $data['reason'], 'closed_at' => now()]);
        $this->system($ticket, 'Ticket clôturé par '.auth('admin')->user()->name.' · '.$data['reason']);
        AuditService::log('Ticket clôturé', $ticket->ref, ['reason' => $data['reason']]);

        return redirect()->route('admin.tickets.index')->with('status', 'Ticket '.$ticket->ref.' clôturé.');
    }

    public function reopen(Ticket $ticket)
    {
        $ticket->update(['status' => 'in_progress', 'close_reason' => null, 'closed_at' => null]);
        $this->system($ticket, 'Ticket rouvert par '.auth('admin')->user()->name);

        return back();
    }

    private function assignTo(Ticket $ticket, ?Admin $admin)
    {
        $ticket->update(['assigned_to' => $admin?->id, 'status' => $admin && $ticket->status === 'new' ? 'in_progress' : $ticket->status]);
        $this->system($ticket, $admin ? 'Assigné à '.$admin->name : 'Assignation retirée');
        AuditService::log('Ticket assigné', $ticket->ref.' → '.($admin->name ?? '—'));

        return back();
    }

    private function system(Ticket $ticket, string $text): void
    {
        $ticket->messages()->create(['kind' => 'system', 'body' => $text]);
        $ticket->touch();
    }
}
