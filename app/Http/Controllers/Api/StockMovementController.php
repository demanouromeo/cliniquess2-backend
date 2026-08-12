<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreStockMovementRequest;
use App\Http\Resources\MedicationResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Medication;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::with('creator');

        if ($medicationId = $request->query('medication_id')) {
            $query->where('medication_id', $medicationId);
        }

        $movements = $query->orderByDesc('id')->paginate($request->integer('per_page', 20));

        return StockMovementResource::collection($movements);
    }

    public function store(StoreStockMovementRequest $request, Medication $medication)
    {
        $type = $request->validated('type');
        $quantity = $request->validated('quantity');
        $isOutbound = str_ends_with($type, '_out');

        if ($isOutbound && $quantity > $medication->stock_quantity) {
            return response()->json(['message' => 'Movement quantity exceeds current stock.'], 422);
        }

        DB::transaction(function () use ($request, $medication, $type, $quantity, $isOutbound) {
            $medication->stockMovements()->create([
                'type' => $type,
                'quantity' => $quantity,
                'note' => $request->validated('note'),
                'created_by' => $request->user()->id,
            ]);

            $medication->update([
                'stock_quantity' => $isOutbound
                    ? $medication->stock_quantity - $quantity
                    : $medication->stock_quantity + $quantity,
            ]);
        });

        return new MedicationResource($medication->fresh());
    }
}
