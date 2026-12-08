<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function index()
    {
        return view('admins.index', ['admins' => Admin::orderBy('name')->get(), 'roles' => config('roles')]);
    }

    public function show(Admin $admin)
    {
        return view('admins.show', [
            'a' => $admin,
            'roles' => config('roles'),
            'modules' => collect(config('navigation'))->flatMap(fn ($s) => $s['items']),
            'logs' => AuditLog::where('admin_id', $admin->id)->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function invite(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:admins,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(array_keys(config('roles')))],
        ]);
        $admin = Admin::create($data + [
            'email' => mb_strtolower($data['email']),
            'status' => 'invited',
            'invited_by' => auth('admin')->id(),
            'invite_token' => Str::random(48),
            'invite_expires_at' => now()->addHours(48),
        ]);
        // TODO : Mail::to($admin)->send(new AdminInvitation($admin));
        AuditService::log('Administrateur invité', $admin->email, ['role' => $admin->role]);

        return back()->with('status', 'Invitation envoyée à '.$admin->email.' (valable 48 h).');
    }

    public function role(Request $request, Admin $admin)
    {
        $role = $request->validate(['role' => ['required', Rule::in(array_keys(config('roles')))]])['role'];
        $this->guardLastSuper($admin, $role !== 'super');
        $old = $admin->role;
        $admin->update(['role' => $role]);
        AuditService::log('Rôle modifié', $admin->email, ['from' => $old, 'to' => $role]);

        return back()->with('status', 'Rôle mis à jour. Les accès changent à la prochaine action.');
    }

    public function status(Request $request, Admin $admin)
    {
        abort_if($admin->is(auth('admin')->user()), 422, 'Vous ne pouvez pas désactiver votre propre compte.');
        $status = $request->validate(['status' => ['required', 'in:active,disabled']])['status'];
        $this->guardLastSuper($admin, $status === 'disabled');
        $admin->update(['status' => $status]);
        AuditService::log('Compte '.($status === 'active' ? 'réactivé' : 'désactivé'), $admin->email);

        return back();
    }

    public function journal(Request $request)
    {
        $q = AuditLog::with('admin')->latest('created_at');
        if ($s = $request->get('q')) {
            $q->where(fn ($w) => $w->where('action', 'like', "%$s%")->orWhere('target', 'like', "%$s%"));
        }

        return view('admins.journal', ['logs' => $q->paginate(50)->withQueryString()]);
    }

    /** Il doit toujours rester au moins un super-administrateur actif. */
    private function guardLastSuper(Admin $admin, bool $removing): void
    {
        if ($removing && $admin->role === 'super' && Admin::where('role', 'super')->where('status', 'active')->count() <= 1) {
            abort(422, 'Impossible : il doit rester au moins un super-administrateur actif.');
        }
    }
}
