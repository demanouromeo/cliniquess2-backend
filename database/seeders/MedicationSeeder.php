<?php

namespace Database\Seeders;

use App\Models\Medication;
use Illuminate\Database\Seeder;

class MedicationSeeder extends Seeder
{
    public function run(): void
    {
        $medications = [
            ['code' => 'PARA-500', 'name' => 'Paracétamol 500mg', 'form' => 'Comprimé', 'unit' => 'boîte', 'price' => 500, 'stock_quantity' => 200, 'low_stock_threshold' => 30],
            ['code' => 'AMOX-500', 'name' => 'Amoxicilline 500mg', 'form' => 'Gélule', 'unit' => 'boîte', 'price' => 1500, 'stock_quantity' => 120, 'low_stock_threshold' => 20],
            ['code' => 'COARTEM', 'name' => 'Artéméther/Luméfantrine (Coartem)', 'form' => 'Comprimé', 'unit' => 'boîte', 'price' => 3000, 'stock_quantity' => 80, 'low_stock_threshold' => 15],
            ['code' => 'IBUP-400', 'name' => 'Ibuprofène 400mg', 'form' => 'Comprimé', 'unit' => 'boîte', 'price' => 750, 'stock_quantity' => 150, 'low_stock_threshold' => 20],
            ['code' => 'OMEP-20', 'name' => 'Oméprazole 20mg', 'form' => 'Gélule', 'unit' => 'boîte', 'price' => 1200, 'stock_quantity' => 90, 'low_stock_threshold' => 15],
            ['code' => 'METRO-250', 'name' => 'Métronidazole 250mg', 'form' => 'Comprimé', 'unit' => 'boîte', 'price' => 900, 'stock_quantity' => 8, 'low_stock_threshold' => 15],
            ['code' => 'CIPRO-500', 'name' => 'Ciprofloxacine 500mg', 'form' => 'Comprimé', 'unit' => 'boîte', 'price' => 2000, 'stock_quantity' => 60, 'low_stock_threshold' => 15],
            ['code' => 'SERUM-SAL', 'name' => 'Sérum salé 0,9% 500ml', 'form' => 'Perfusion', 'unit' => 'poche', 'price' => 1500, 'stock_quantity' => 100, 'low_stock_threshold' => 20],
            ['code' => 'PARA-INJ', 'name' => 'Paracétamol injectable', 'form' => 'Ampoule', 'unit' => 'boîte', 'price' => 2500, 'stock_quantity' => 40, 'low_stock_threshold' => 10],
            ['code' => 'FER-FOL', 'name' => 'Fer + Acide folique', 'form' => 'Comprimé', 'unit' => 'boîte', 'price' => 1000, 'stock_quantity' => 70, 'low_stock_threshold' => 15],
            ['code' => 'SRO', 'name' => 'Sels de Réhydratation Orale (SRO)', 'form' => 'Sachet', 'unit' => 'sachet', 'price' => 300, 'stock_quantity' => 5, 'low_stock_threshold' => 25],
            ['code' => 'DICLO-INJ', 'name' => 'Diclofénac injectable', 'form' => 'Ampoule', 'unit' => 'boîte', 'price' => 1800, 'stock_quantity' => 35, 'low_stock_threshold' => 10],
            ['code' => 'FANSIDAR', 'name' => 'Sulfadoxine-Pyriméthamine (Fansidar)', 'form' => 'Comprimé', 'unit' => 'boîte', 'price' => 1000, 'stock_quantity' => 50, 'low_stock_threshold' => 15],
        ];

        foreach ($medications as $medication) {
            Medication::updateOrCreate(['code' => $medication['code']], $medication);
        }
    }
}
