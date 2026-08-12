<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreImagingExamRequest;
use App\Http\Requests\Api\UpdateImagingExamRequest;
use App\Http\Resources\ImagingExamResource;
use App\Models\ImagingExam;
use Illuminate\Http\Request;

class ImagingExamController extends Controller
{
    public function index(Request $request)
    {
        $query = ImagingExam::query();

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $imagingExams = $query->orderBy('name')->get();

        return ImagingExamResource::collection($imagingExams);
    }

    public function store(StoreImagingExamRequest $request)
    {
        $imagingExam = ImagingExam::create($request->validated());

        return new ImagingExamResource($imagingExam);
    }

    public function show(ImagingExam $imagingExam)
    {
        return new ImagingExamResource($imagingExam);
    }

    public function update(UpdateImagingExamRequest $request, ImagingExam $imagingExam)
    {
        $imagingExam->update($request->validated());

        return new ImagingExamResource($imagingExam);
    }

    public function destroy(ImagingExam $imagingExam)
    {
        $imagingExam->update(['is_active' => false]);

        return response()->noContent();
    }
}
