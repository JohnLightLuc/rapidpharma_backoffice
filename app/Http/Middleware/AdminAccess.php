<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage : ->middleware('access:pharmas')      lecture
 *         ->middleware('access:pharmas,w')    modification
 */
class AdminAccess
{
    public function handle(Request $request, Closure $next, string $module, string $level = 'r'): Response
    {
        $admin = $request->user('admin');

        if (! $admin || ! $admin->isActive()) {
            auth('admin')->logout();

            return redirect()->route('admin.login');
        }

        $ok = $level === 'w' ? $admin->canWrite($module) : $admin->canRead($module);
        abort_unless($ok, 403, 'Votre rôle ne donne pas accès à ce module.');

        view()->share('canWrite', $admin->canWrite($module));

        return $next($request);
    }
}
