<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePatientRequest;
use App\Http\Requests\Api\UpdatePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $query = Patient::query();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('patient_number', 'like', "%{$search}%")
                    ->orWhere('csu_number', 'like', "%{$search}%");
            });
        }

        $patients = $query->orderBy('last_name')->orderBy('first_name')->paginate($request->integer('per_page', 20));

        return PatientResource::collection($patients);
    }

    public function store(StorePatientRequest $request)
    {
        $patient = DB::transaction(function () use ($request) {
            $patientNumber = 'P-'.str_pad((string) ((int) Patient::withTrashed()->max('id') + 1), 6, '0', STR_PAD_LEFT);

            return Patient::create($request->validated() + [
                'patient_number' => $patientNumber,
                'created_by' => $request->user()->id,
            ]);
        });

        return new PatientResource($patient);
    }

    public function show(Patient $patient)
    {
        return new PatientResource($patient);
    }

    public function update(UpdatePatientRequest $request, Patient $patient)
    {
        $patient->update($request->validated());

        return new PatientResource($patient);
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();

        return response()->noContent();
    }

    public function uploadAvatar(Request $request, Patient $patient)
    {
        $request->validate(['avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        if ($patient->avatar_path) {
            Storage::disk('public')->delete($patient->avatar_path);
        }

        $path = $request->file('avatar')->store('patient-avatars', 'public');
        $patient->update(['avatar_path' => $path]);

        return new PatientResource($patient->fresh());
    }

    public function destroyAvatar(Patient $patient)
    {
        if ($patient->avatar_path) {
            Storage::disk('public')->delete($patient->avatar_path);
            $patient->update(['avatar_path' => null]);
        }

        return new PatientResource($patient->fresh());
    }
}
