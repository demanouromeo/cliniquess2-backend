<?php

namespace Database\Seeders;

use App\Models\Ward;
use Illuminate\Database\Seeder;

class WardSeeder extends Seeder
{
    public function run(): void
    {
        $wards = [
            ['code' => 'MED', 'name' => 'Médecine Générale', 'beds' => 6],
            ['code' => 'PED', 'name' => 'Pédiatrie', 'beds' => 4],
            ['code' => 'OBS', 'name' => 'Observation / Urgences', 'beds' => 4],
        ];

        foreach ($wards as $wardData) {
            $ward = Ward::updateOrCreate(
                ['code' => $wardData['code']],
                ['name' => $wardData['name'], 'is_active' => true],
            );

            for ($i = 1; $i <= $wardData['beds']; $i++) {
                $ward->beds()->updateOrCreate([
                    'code' => $wardData['code'].'-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                ], ['status' => 'available']);
            }
        }
    }
}
