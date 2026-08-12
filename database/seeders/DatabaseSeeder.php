<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ServiceSeeder::class,
            WardSeeder::class,
            LabTestSeeder::class,
            ImagingExamSeeder::class,
            MedicationSeeder::class,
        ]);

        $admin = User::factory()->create([
            'name' => 'Administrateur',
            'email' => 'admin@cliniquess.cm',
            'password' => 'password',
        ]);
        $admin->assignRole('super-admin');
    }
}
