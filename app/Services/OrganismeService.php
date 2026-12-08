<?php

namespace App\Services;

use App\Models\Organisme;

class OrganismeService
{
    /**
     * Ajoute un organisme au référentiel commun s'il n'existe pas (comparaison
     * insensible à la casse) ; le nom est enregistré en MAJUSCULES.
     */
    public function findOrDeclare(string $name, string $type, string $byType, int $byId): Organisme
    {
        $normalized = mb_strtoupper(preg_replace('/\s+/', ' ', trim($name)));

        return Organisme::firstOrCreate(
            ['name' => $normalized],
            ['type' => $type, 'status' => 'new', 'declared_by_type' => $byType, 'declared_by_id' => $byId]
        );
    }

    /** Fusionne un doublon : les officines et clients liés basculent vers la cible. */
    public function merge(Organisme $dup, Organisme $target): void
    {
        $target->pharmacies()->syncWithoutDetaching($dup->pharmacies()->pluck('pharmacies.id'));
        $target->clients()->syncWithoutDetaching($dup->clients()->pluck('clients.id'));
        $dup->pharmacies()->detach();
        $dup->clients()->detach();
        $dup->update(['status' => 'merged', 'merged_into' => $target->id]);
        AuditService::log('Organisme fusionné', $dup->name.' → '.$target->name);
    }
}
