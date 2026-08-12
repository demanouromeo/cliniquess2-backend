<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DischargeAdmissionRequest;
use App\Http\Requests\Api\StoreAdmissionRequest;
use App\Http\Resources\AdmissionResource;
use App\Models\Admission;
use App\Models\Bed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        $query = Admission::with(['patient', 'bed.ward', 'admittingDoctor']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($patientId = $request->query('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('diagnosis', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($p) use ($search) {
                        $p->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        $admissions = $query->orderByDesc('admitted_at')->paginate($request->integer('per_page', 20));

        return AdmissionResource::collection($admissions);
    }

    public function store(StoreAdmissionRequest $request)
    {
        $bed = Bed::findOrFail($request->validated('bed_id'));

        if ($bed->status !== 'available') {
            return response()->json(['message' => 'Selected bed is not available.'], 422);
        }

        $admission = DB::transaction(function () use ($request, $bed) {
            $admission = Admission::create([
                'patient_id' => $request->validated('patient_id'),
                'bed_id' => $bed->id,
                'admitting_doctor_id' => $request->validated('admitting_doctor_id'),
                'reason' => $request->validated('reason'),
                'diagnosis' => $request->validated('diagnosis'),
                'status' => 'active',
                'admitted_at' => $request->input('admitted_at', now()),
                'created_by' => $request->user()->id,
            ]);

            $bed->update(['status' => 'occupied']);

            return $admission;
        });

        return new AdmissionResource($admission->load(['patient', 'bed.ward', 'admittingDoctor']));
    }

    public function show(Admission $admission)
    {
        return new AdmissionResource($admission->load(['patient', 'bed.ward', 'admittingDoctor', 'creator', 'notes.author']));
    }

    public function discharge(DischargeAdmissionRequest $request, Admission $admission)
    {
        if (! $admission->isActive()) {
            return response()->json(['message' => 'This admission has already been discharged.'], 422);
        }

        DB::transaction(function () use ($request, $admission) {
            $admission->update([
                'status' => 'discharged',
                'discharged_at' => $request->input('discharged_at', now()),
                'discharge_summary' => $request->validated('discharge_summary'),
            ]);

            $admission->bed->update(['status' => 'available']);
        });

        return new AdmissionResource($admission->fresh(['patient', 'bed.ward', 'admittingDoctor', 'notes.author']));
    }
}
