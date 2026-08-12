<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAdmissionNoteRequest;
use App\Http\Resources\AdmissionResource;
use App\Models\Admission;

class AdmissionNoteController extends Controller
{
    public function store(StoreAdmissionNoteRequest $request, Admission $admission)
    {
        $admission->notes()->create([
            'author_id' => $request->user()->id,
            'note' => $request->validated('note'),
        ]);

        return new AdmissionResource($admission->fresh(['patient', 'bed.ward', 'admittingDoctor', 'notes.author']));
    }
}
