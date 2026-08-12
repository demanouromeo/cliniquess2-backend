<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreWardRequest;
use App\Http\Requests\Api\UpdateWardRequest;
use App\Http\Resources\WardResource;
use App\Models\Ward;
use Illuminate\Http\Request;

class WardController extends Controller
{
    public function index(Request $request)
    {
        $query = Ward::with('beds');

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $wards = $query->orderBy('name')->get();

        return WardResource::collection($wards);
    }

    public function store(StoreWardRequest $request)
    {
        $ward = Ward::create($request->validated());

        return new WardResource($ward);
    }

    public function show(Ward $ward)
    {
        return new WardResource($ward->load('beds'));
    }

    public function update(UpdateWardRequest $request, Ward $ward)
    {
        $ward->update($request->validated());

        return new WardResource($ward->load('beds'));
    }

    public function destroy(Ward $ward)
    {
        $ward->update(['is_active' => false]);

        return response()->noContent();
    }
}
