<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\CollectionBox;
use App\Models\Organisme;
use App\Models\Pharmacy;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Aïcha Koffi', 'aicha.koffi@rapidpharma.ci', 'super'],
            ['Yves Brou', 'yves.brou@rapidpharma.ci', 'support'],
            ['Fanta Sylla', 'fanta.sylla@rapidpharma.ci', 'ref'],
            ['Serge Aka', 'serge.aka@rapidpharma.ci', 'fin'],
            ['Dr Kpan Olivier', 'olivier.kpan@rapidpharma.ci', 'lecture'],
        ] as [$name, $email, $role]) {
            Admin::updateOrCreate(['email' => $email], ['name' => $name, 'role' => $role, 'status' => 'active']);
        }

        $pharmacies = [
            ['OFF-0102', 'Pharmacie des Deux Plateaux', 'Cocody', 'Deux Plateaux Vallons', 5.3712, -3.9986, 'Dr Kouamé Ange'],
            ['OFF-0105', 'Pharmacie du Banco', 'Yopougon', 'Selmer', 5.3365, -4.0745, 'Dr Traoré Ibrahim'],
            ['OFF-0108', 'Pharmacie Sicogi', 'Yopougon', 'Sicogi', 5.3290, -4.0670, 'Dr N\'Guessan Paul'],
            ['OFF-0111', 'Pharmacie de la Riviera', 'Cocody', 'Riviera 2', 5.3530, -3.9620, 'Dr Yao Estelle'],
            ['OFF-0114', 'Pharmacie Siporex', 'Yopougon', 'Siporex', 5.3420, -4.0820, 'Dr Bamba Fatou'],
            ['OFF-0117', 'Pharmacie du Plateau', 'Plateau', 'Avenue Chardy', 5.3220, -4.0180, 'Dr Koné Moussa'],
        ];
        foreach ($pharmacies as [$code, $name, $commune, $quartier, $lat, $lng, $tit]) {
            $p = Pharmacy::updateOrCreate(['code' => $code], compact('name', 'commune', 'quartier', 'lat', 'lng') + ['titulaire' => $tit, 'status' => 'active', 'validated_at' => now()]);
            $bx = 'BX-'.substr($code, -4);
            CollectionBox::updateOrCreate(['pharmacy_id' => $p->id], [
                'code' => $bx, 'qr_payload' => 'RAPIDPHARMA-BOX-'.$bx, 'capacity' => 40, 'fill' => random_int(4, 38),
                'description' => 'Box installée à droite du comptoir principal, accessible aux heures d\'ouverture.', 'installed_at' => now()->subMonths(2),
            ]);
        }

        foreach ([['MCI', 'assurance'], ['ASCOMA', 'gestionnaire'], ['MUGEFCI', 'mutuelle'], ['CNAM / CMU', 'assurance'], ['SANLAM', 'assurance'], ['ALLIANZ', 'assurance'], ['NSIA', 'assurance'], ['BON DE PRISE EN CHARGE ENTREPRISE', 'bon']] as [$n, $t]) {
            Organisme::firstOrCreate(['name' => $n], ['type' => $t, 'status' => 'ok']);
        }
    }
}
