<?php

namespace Database\Seeders;

use App\Models\CollectionBox;
use App\Models\Organisme;
use App\Models\Pharmacy;
use App\Models\PharmacyUser;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $p = Pharmacy::updateOrCreate(['code' => 'OFF-0102'], [
            'name' => 'Pharmacie Les Flamboyants', 'agrement' => 'AGR-2019-0457', 'commune' => 'Cocody', 'quartier' => 'Angré 8e tranche',
            'address' => 'Carrefour Prière, face station Total', 'lat' => 5.3964, 'lng' => -3.9892, 'phone' => '27 22 52 18 40',
            'titulaire' => 'Dr Koné Aminata', 'titulaire_ordre' => 'ONPCI-2154', 'status' => 'active', 'available' => true, 'validated_at' => now(),
            'services' => ['Parapharmacie', 'Prise de tension', 'Test de glycémie'],
        ]);
        PharmacyUser::updateOrCreate(['phone' => '0758171619'], ['pharmacy_id' => $p->id, 'name' => 'Dr Koné Aminata', 'role' => 'titulaire', 'rights' => array_keys(config('rights')), 'active' => true]);
        PharmacyUser::updateOrCreate(['phone' => '0544120987'], ['pharmacy_id' => $p->id, 'name' => 'Yao Serge', 'role' => 'assistant', 'rights' => ['home', 'reply', 'codes', 'retrait', 'chat'], 'active' => true]);
        PharmacyUser::updateOrCreate(['phone' => '0102334455'], ['pharmacy_id' => $p->id, 'name' => 'Bamba Mariam', 'role' => 'assistant', 'rights' => ['home', 'codes', 'retrait', 'box'], 'active' => true]);

        foreach (['MCI', 'ASCOMA', 'MUGEFCI', 'CNAM / CMU', 'SANLAM'] as $n) {
            $o = Organisme::firstOrCreate(['name' => $n], ['type' => 'assurance', 'status' => 'ok']);
            $p->organismes()->syncWithoutDetaching([$o->id]);
        }

        CollectionBox::updateOrCreate(['pharmacy_id' => $p->id], [
            'code' => 'BX-0102', 'qr_payload' => 'RAPIDPHARMA-BOX-BX-0102', 'capacity' => 40, 'fill' => 27,
            'description' => 'Box verte à droite du comptoir principal, accessible aux heures d\'ouverture.', 'installed_at' => now()->subMonths(3),
        ]);
    }
}
