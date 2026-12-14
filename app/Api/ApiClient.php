<?php

namespace App\Api;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/** Seul point d'accès aux données : l'API RapidPharma, avec le jeton de l'administrateur connecté. */
class ApiClient
{
    private const TOKEN = 'api_token';

    public function get(string $path, array $query = []): array
    {
        return $this->send('GET', $path, ['query' => $query]);
    }

    /** Toutes les pages d'une liste paginée, jusqu'à $maxPages pages. */
    public function all(string $path, array $query = [], int $maxPages = 40): array
    {
        $all = [];
        $page = 1;
        do {
            $result = $this->get($path, ['page' => $page] + $query);
            array_push($all, ...$result['data']);
        } while ($page++ < min($result['meta']['last_page'] ?? 1, $maxPages));

        return $all;
    }

    public function post(string $path, array $body = []): array
    {
        return $this->send('POST', $path, ['json' => $body]);
    }

    public function put(string $path, array $body = []): array
    {
        return $this->send('PUT', $path, ['json' => $body]);
    }

    public function patch(string $path, array $body = []): array
    {
        return $this->send('PATCH', $path, ['json' => $body]);
    }

    public function delete(string $path): array
    {
        return $this->send('DELETE', $path, []);
    }

    /** Envoi d'un fichier reçu du navigateur (photo), avec les autres champs du formulaire. */
    public function upload(string $path, string $field, UploadedFile $file, array $body = []): array
    {
        $multipart = [['name' => $field, 'contents' => fopen($file->getRealPath(), 'r'), 'filename' => $file->getClientOriginalName()]];
        foreach ($body as $name => $value) {
            $multipart[] = ['name' => $name, 'contents' => (string) $value];
        }

        return $this->send('POST', $path, ['multipart' => $multipart]);
    }

    /** Le jeton reste côté serveur, chiffré dans la session : le navigateur ne le reçoit jamais. */
    public function remember(string $token): void
    {
        session()->put(self::TOKEN, encrypt($token));
    }

    public function hasToken(): bool
    {
        return session()->has(self::TOKEN);
    }

    private function send(string $method, string $path, array $options): array
    {
        $request = Http::baseUrl(config('rapidpharma.api.url'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(config('rapidpharma.api.timeout'))
            // Adresse de l'administrateur, pour le journal d'audit et les limites d'envoi de codes.
            ->withHeaders(['X-Forwarded-For' => request()->ip()]);

        if (isset($options['multipart'])) {
            $request->asMultipart();
        }

        if ($this->hasToken()) {
            $request->withToken(decrypt(session(self::TOKEN)));
        }

        try {
            $response = $request->send($method, "admin/{$path}", $options);
        } catch (ConnectionException $e) {
            throw new ApiException(503, 'api_unreachable', 'Le service est momentanément indisponible. Réessayez dans un instant.', previous: $e);
        }

        if ($response->successful()) {
            return $response->json() ?? [];
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $message = match (true) {
            $response->serverError() && ! isset($body['error']) => 'Le service a rencontré une erreur. Réessayez dans un instant.',
            $response->status() === 429 && ! isset($body['error']) => 'Trop de demandes en peu de temps. Patientez une minute.',
            default => $body['message'] ?? 'La demande a été refusée.',
        };

        throw new ApiException($response->status(), $body['error'] ?? 'http_'.$response->status(), $message, $body);
    }
}
