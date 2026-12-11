<?php

namespace App\Api;

use Illuminate\Auth\GenericUser;

/** Administrateur connecté, tel que l'API le décrit (`GET admin/me`). Les droits viennent de l'API. */
class ApiAdmin extends GenericUser
{
    public function canRead(string $module): bool
    {
        return isset($this->attributes['access'][$module]);
    }

    public function canWrite(string $module): bool
    {
        return ($this->attributes['access'][$module] ?? null) === 'w';
    }

    public function isActive(): bool
    {
        return $this->attributes['status'] === 'active';
    }

    /** Pas de « rester connecté » : l'API limite la durée d'une connexion. */
    public function getRememberToken(): string
    {
        return '';
    }

    public function setRememberToken($value): void {}
}
