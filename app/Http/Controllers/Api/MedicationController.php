<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMedicationRequest;
use App\Http\Requests\Api\UpdateMedicationRequest;
use App\Http\Resources\MedicationResource;
use App\Models\Medication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MedicationController extends Controller
{
    public function index(Request $request)
    {
        $query = Medication::query();

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $medications = $query->orderBy('name')->get();

        return MedicationResource::collection($medications);
    }

    public function store(StoreMedicationRequest $request)
    {
        $medication = DB::transaction(function () use ($request) {
            $initialStock = $request->integer('stock_quantity', 0);

            $medication = Medication::create($request->safe()->except('stock_quantity') + [
                'stock_quantity' => 0,
            ]);

            if ($initialStock > 0) {
                $medication->stockMovements()->create([
                    'type' => 'purchase_in',
                    'quantity' => $initialStock,
                    'note' => 'Stock initial',
                    'created_by' => $request->user()->id,
                ]);
                $medication->update(['stock_quantity' => $initialStock]);
            }

            return $medication;
        });

        return new MedicationResource($medication);
    }

    public function show(Medication $medication)
    {
        return new MedicationResource($medication);
    }

    public function update(UpdateMedicationRequest $request, Medication $medication)
    {
        $medication->update($request->validated());

        return new MedicationResource($medication);
    }

    public function destroy(Medication $medication)
    {
        $medication->update(['is_active' => false]);

        return response()->noContent();
    }
}
