<?php

namespace Database\Seeders;

use App\Models\ImagingExam;
use Illuminate\Database\Seeder;

class ImagingExamSeeder extends Seeder
{
    public function run(): void
    {
        $exams = [
            ['code' => 'RX-THORAX', 'name' => 'Radiographie thoracique', 'modality' => 'Radiographie', 'price' => 15000],
            ['code' => 'RX-STD', 'name' => 'Radiographie standard (membre)', 'modality' => 'Radiographie', 'price' => 12000],
            ['code' => 'ECHO-ABDO', 'name' => 'Échographie abdominale', 'modality' => 'Échographie', 'price' => 20000],
            ['code' => 'ECHO-OBST', 'name' => 'Échographie obstétricale', 'modality' => 'Échographie', 'price' => 20000],
            ['code' => 'SCAN-CEREB', 'name' => 'Scanner cérébral', 'modality' => 'Scanner', 'price' => 60000],
        ];

        foreach ($exams as $exam) {
            ImagingExam::updateOrCreate(['code' => $exam['code']], $exam);
        }
    }
}
