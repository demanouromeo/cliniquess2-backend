<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLabTestRequest;
use App\Http\Requests\Api\UpdateLabTestRequest;
use App\Http\Resources\LabTestResource;
use App\Models\LabTest;
use Illuminate\Http\Request;

class LabTestController extends Controller
{
    public function index(Request $request)
    {
        $query = LabTest::query();

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $labTests = $query->orderBy('name')->get();

        return LabTestResource::collection($labTests);
    }

    public function store(StoreLabTestRequest $request)
    {
        $labTest = LabTest::create($request->validated());

        return new LabTestResource($labTest);
    }

    public function show(LabTest $labTest)
    {
        return new LabTestResource($labTest);
    }

    public function update(UpdateLabTestRequest $request, LabTest $labTest)
    {
        $labTest->update($request->validated());

        return new LabTestResource($labTest);
    }

    public function destroy(LabTest $labTest)
    {
        $labTest->update(['is_active' => false]);

        return response()->noContent();
    }
}
