<?php

namespace App\Api;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Réponse en erreur de l'API, ou API injoignable (503). `message` est affichable. */
class ApiException extends Exception
{
    public function __construct(
        public readonly int $status,
        public readonly string $error,
        string $message,
        public readonly array $body = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** La connexion n'est plus valable : jeton expiré ou compte désactivé. */
    public function endsSession(): bool
    {
        return $this->status === 401 || $this->error === 'account_disabled';
    }

    public function render(Request $request): Response
    {
        if ($this->endsSession()) {
            $request->session()->invalidate();

            return redirect()->route('admin.login')->with('status', 'Votre connexion a expiré. Connectez-vous de nouveau.');
        }

        if ($request->isMethodSafe()) {
            return response()->view('errors.api', ['status' => $this->status, 'message' => $this->getMessage()], $this->status);
        }

        return back()->withInput()->withErrors($this->body['errors'] ?? ['api' => $this->getMessage()]);
    }

    /**
     * Seules les pannes vont dans les logs. Écriture directe : le rapport habituel de Laravel relit
     * l'utilisateur connecté, donc rappellerait l'API en panne, sans fin.
     */
    public function report(): void
    {
        if ($this->status >= 500) {
            Log::error("API : {$this->getMessage()}", ['status' => $this->status, 'error' => $this->error, 'cause' => $this->getPrevious()?->getMessage()]);
        }
    }
}
