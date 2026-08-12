<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['code' => 'CONS-GEN', 'name' => 'Consultation générale', 'category' => 'Consultation', 'price' => 5000],
            ['code' => 'CONS-SPEC', 'name' => 'Consultation spécialiste', 'category' => 'Consultation', 'price' => 10000],
            ['code' => 'HOSP-JOUR', 'name' => 'Hospitalisation (par jour)', 'category' => 'Hospitalisation', 'price' => 15000],
            ['code' => 'ACCOUCHEMENT', 'name' => 'Accouchement simple', 'category' => 'Maternité', 'price' => 50000],
            ['code' => 'BLOC-OP', 'name' => 'Intervention au bloc opératoire', 'category' => 'Chirurgie', 'price' => 100000],
            ['code' => 'PRELEVEMENT', 'name' => 'Prélèvement d\'échantillon', 'category' => 'Laboratoire', 'price' => 3000],
            ['code' => 'SCANNER', 'name' => 'Scanner', 'category' => 'Imagerie', 'price' => 40000],
            ['code' => 'PERFUSION', 'name' => 'Perfusion', 'category' => 'Soins infirmiers', 'price' => 7000],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(['code' => $service['code']], $service);
        }
    }
}
