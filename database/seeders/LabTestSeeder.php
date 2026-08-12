<?php

namespace Database\Seeders;

use App\Models\LabTest;
use Illuminate\Database\Seeder;

class LabTestSeeder extends Seeder
{
    public function run(): void
    {
        $tests = [
            ['code' => 'NFS', 'name' => 'Numération Formule Sanguine (NFS)', 'sample_type' => 'Sang', 'unit' => null, 'reference_range' => null, 'price' => 6000],
            ['code' => 'GLYC', 'name' => 'Glycémie à jeun', 'sample_type' => 'Sang', 'unit' => 'g/L', 'reference_range' => '0.70 - 1.10', 'price' => 3000],
            ['code' => 'GROUPAGE', 'name' => 'Groupage sanguin ABO/Rhésus', 'sample_type' => 'Sang', 'unit' => null, 'reference_range' => null, 'price' => 3500],
            ['code' => 'VIH', 'name' => 'Test de dépistage VIH', 'sample_type' => 'Sang', 'unit' => null, 'reference_range' => null, 'price' => 4000],
            ['code' => 'GE', 'name' => 'Goutte épaisse (paludisme)', 'sample_type' => 'Sang', 'unit' => null, 'reference_range' => 'Négatif', 'price' => 2500],
            ['code' => 'CREAT', 'name' => 'Créatininémie', 'sample_type' => 'Sang', 'unit' => 'mg/L', 'reference_range' => '6 - 13', 'price' => 4500],
            ['code' => 'TRANSA', 'name' => 'Transaminases (ASAT/ALAT)', 'sample_type' => 'Sang', 'unit' => 'UI/L', 'reference_range' => '5 - 40', 'price' => 6000],
            ['code' => 'ECBU', 'name' => 'Examen cytobactériologique des urines (ECBU)', 'sample_type' => 'Urine', 'unit' => null, 'reference_range' => null, 'price' => 7000],
            ['code' => 'BHCG', 'name' => 'Test de grossesse (BHCG)', 'sample_type' => 'Sang/Urine', 'unit' => null, 'reference_range' => 'Négatif', 'price' => 3000],
        ];

        foreach ($tests as $test) {
            LabTest::updateOrCreate(['code' => $test['code']], $test);
        }
    }
}
