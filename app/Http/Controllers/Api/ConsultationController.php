<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreConsultationRequest;
use App\Http\Requests\Api\UpdateConsultationRequest;
use App\Http\Resources\ConsultationResource;
use App\Models\Appointment;
use App\Models\Consultation;
use Illuminate\Http\Request;

class ConsultationController extends Controller
{
    public function index(Request $request)
    {
        $query = Consultation::with(['patient', 'doctor']);

        if ($patientId = $request->query('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($doctorId = $request->query('doctor_id')) {
            $query->where('doctor_id', $doctorId);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('diagnosis', 'like', "%{$search}%")
                    ->orWhere('chief_complaint', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($p) use ($search) {
                        $p->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('doctor', function ($d) use ($search) {
                        $d->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $consultations = $query->orderByDesc('visit_date')->paginate($request->integer('per_page', 20));

        return ConsultationResource::collection($consultations);
    }

    public function store(StoreConsultationRequest $request)
    {
        $consultation = Consultation::create($request->validated());

        if ($consultation->appointment_id) {
            Appointment::whereKey($consultation->appointment_id)->update(['status' => 'completed']);
        }

        return new ConsultationResource($consultation->load(['patient', 'doctor']));
    }

    public function show(Consultation $consultation)
    {
        return new ConsultationResource($consultation->load(['patient', 'doctor']));
    }

    public function update(UpdateConsultationRequest $request, Consultation $consultation)
    {
        $consultation->update($request->validated());

        return new ConsultationResource($consultation->load(['patient', 'doctor']));
    }

    public function destroy(Consultation $consultation)
    {
        $consultation->delete();

        return response()->noContent();
    }
}
