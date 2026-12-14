<?php

namespace App\Http\Controllers\Admin;

use App\Api\ApiClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Comptes de l'équipe et journal d'audit. Seul un super-administrateur modifie un compte. */
class AdminController extends Controller
{
    public function __construct(private ApiClient $api) {}

    /** Une page, deux onglets : le journal d'audit (par défaut) et l'équipe. */
    public function index(Request $request)
    {
        $tab = $request->get('onglet') === 'equipe' ? 'equipe' : 'journal';

        return view('admins.index', [
            'tab' => $tab,
            'admins' => $this->api->get('admins')['data'],
            'roles' => $this->roles(),
            'journal' => $tab === 'journal' ? $this->api->get('journal', array_filter($request->only('q', 'page'))) : null,
        ]);
    }

    public function show(int $admin)
    {
        $a = collect($this->api->get('admins')['data'])->firstWhere('id', $admin);
        abort_unless($a, 404);

        return view('admins.show', [
            'a' => $a,
            'roles' => $this->roles(),
            'modules' => collect(config('navigation'))->flatMap(fn ($s) => $s['items']),
        ]);
    }

    public function invite(Request $request)
    {
        $a = $this->api->post('admins', array_filter($request->only('name', 'email', 'phone', 'role', 'message')))['data'];

        return redirect()->route('admin.admins.index', ['onglet' => 'equipe'])->with('status', "Invitation envoyée à {$a['email']}, valable 48 h.");
    }

    public function resend(int $admin)
    {
        $a = $this->api->post("admins/{$admin}/invitation")['data'];

        return back()->with('status', "Nouvelle invitation envoyée à {$a['email']}. L'ancien lien ne marche plus.");
    }

    public function role(Request $request, int $admin)
    {
        $this->api->patch("admins/{$admin}", $request->only('role'));

        return back()->with('status', 'Rôle modifié. Les accès changent à la prochaine action.');
    }

    public function status(Request $request, int $admin)
    {
        $a = $this->api->patch("admins/{$admin}", $request->only('status'))['data'];

        return back()->with('status', $a['status'] === 'disabled' ? 'Compte désactivé : ses connexions sont fermées.' : 'Compte réactivé.');
    }

    public function journal(Request $request)
    {
        return redirect()->route('admin.admins.index', array_filter($request->only('q', 'page')));
    }

    /** Rôles proposés par l'API : clé => libellé et description. */
    private function roles(): array
    {
        return collect($this->api->get('roles')['data'])->keyBy('role')->all();
    }
}
