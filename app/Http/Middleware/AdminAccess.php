<?php

namespace App\Http\Middleware;

use App\Api\ApiAdmin;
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

        // Écran pas encore relié à l'API : il lit la base locale de démonstration, sans pouvoir la modifier.
        $notConnected = $admin instanceof ApiAdmin && ! in_array($module, config('rapidpharma.api.modules'), true);
        if ($notConnected && $level === 'w') {
            $to = $request->isMethodSafe() ? redirect()->route('admin.dashboard') : back();

            return $to->withErrors(['api' => "Modification impossible : cet écran n'est pas encore relié à l'API."]);
        }

        view()->share('notConnected', $notConnected);
        view()->share('canWrite', ! $notConnected && $admin->canWrite($module));

        return $next($request);
    }
}
