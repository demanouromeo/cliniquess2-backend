<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBedRequest;
use App\Http\Requests\Api\UpdateBedRequest;
use App\Http\Resources\BedResource;
use App\Models\Bed;
use Illuminate\Http\Request;

class BedController extends Controller
{
    public function index(Request $request)
    {
        $query = Bed::with('ward');

        if ($wardId = $request->query('ward_id')) {
            $query->where('ward_id', $wardId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $beds = $query->orderBy('code')->get();

        return BedResource::collection($beds);
    }

    public function store(StoreBedRequest $request)
    {
        $bed = Bed::create($request->validated());

        return new BedResource($bed->load('ward'));
    }

    public function update(UpdateBedRequest $request, Bed $bed)
    {
        $newStatus = $request->validated('status');

        if ($newStatus && $bed->status === 'occupied' && in_array($newStatus, ['maintenance', 'out_of_service'], true)) {
            return response()->json(['message' => 'Cannot take an occupied bed out of service. Discharge the patient first.'], 422);
        }

        $bed->update($request->validated());

        return new BedResource($bed->load('ward'));
    }
}
