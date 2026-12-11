<?php

namespace App\Api;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

/** Relit le compte dans l'API à chaque page : un changement de rôle ou une désactivation agit tout de suite (RG-15). */
class ApiUserProvider implements UserProvider
{
    public function __construct(private ApiClient $api) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        if (! $this->api->hasToken()) {
            return null;
        }

        try {
            return new ApiAdmin($this->api->get('me')['data']);
        } catch (ApiException $e) {
            return $e->endsSession() ? null : throw $e;
        }
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void {}

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        return null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return false;
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void {}
}
