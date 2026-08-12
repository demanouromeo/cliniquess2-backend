<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAntenatalVisitRequest;
use App\Http\Resources\AntenatalVisitResource;
use App\Models\AntenatalVisit;
use Illuminate\Http\Request;

class AntenatalVisitController extends Controller
{
    public function index(Request $request)
    {
        $query = AntenatalVisit::with(['patient', 'recordedBy']);

        if ($patientId = $request->query('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($search = $request->query('search')) {
            $query->whereHas('patient', function ($p) use ($search) {
                $p->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $visits = $query->orderByDesc('visit_date')->paginate($request->integer('per_page', 20));

        return AntenatalVisitResource::collection($visits);
    }

    public function store(StoreAntenatalVisitRequest $request)
    {
        $visit = AntenatalVisit::create([
            'patient_id' => $request->validated('patient_id'),
            'visit_date' => $request->input('visit_date', now()),
            'gestational_age_weeks' => $request->validated('gestational_age_weeks'),
            'weight_kg' => $request->validated('weight_kg'),
            'blood_pressure' => $request->validated('blood_pressure'),
            'fundal_height_cm' => $request->validated('fundal_height_cm'),
            'fetal_heartbeat' => $request->validated('fetal_heartbeat'),
            'next_visit_date' => $request->validated('next_visit_date'),
            'notes' => $request->validated('notes'),
            'recorded_by' => $request->user()->id,
        ]);

        return new AntenatalVisitResource($visit->load(['patient', 'recordedBy']));
    }

    public function show(AntenatalVisit $antenatalVisit)
    {
        return new AntenatalVisitResource($antenatalVisit->load(['patient', 'recordedBy']));
    }
}
