<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RecordLabResultsRequest;
use App\Http\Requests\Api\StoreLabOrderRequest;
use App\Http\Resources\LabOrderResource;
use App\Models\LabOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LabOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = LabOrder::with(['patient', 'orderedBy', 'items']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($patientId = $request->query('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($search = $request->query('search')) {
            $query->whereHas('patient', function ($p) use ($search) {
                $p->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $labOrders = $query->orderByDesc('ordered_at')->paginate($request->integer('per_page', 20));

        return LabOrderResource::collection($labOrders);
    }

    public function store(StoreLabOrderRequest $request)
    {
        $labOrder = DB::transaction(function () use ($request) {
            $labOrder = LabOrder::create([
                'patient_id' => $request->validated('patient_id'),
                'consultation_id' => $request->validated('consultation_id'),
                'ordered_by' => $request->user()->id,
                'status' => 'ordered',
                'ordered_at' => $request->input('ordered_at', now()),
            ]);

            $labOrder->items()->createMany(
                collect($request->validated('lab_test_ids'))->map(fn ($labTestId) => ['lab_test_id' => $labTestId])
            );

            return $labOrder;
        });

        return new LabOrderResource($labOrder->load(['patient', 'orderedBy', 'items.labTest']));
    }

    public function show(LabOrder $labOrder)
    {
        return new LabOrderResource($labOrder->load(['patient', 'orderedBy', 'items.labTest', 'items.resultedBy']));
    }

    public function collect(LabOrder $labOrder)
    {
        if ($labOrder->status !== 'ordered') {
            return response()->json(['message' => 'Only orders awaiting sample collection can be marked collected.'], 422);
        }

        $labOrder->update(['status' => 'collected', 'collected_at' => now()]);

        return new LabOrderResource($labOrder->load(['patient', 'orderedBy', 'items.labTest']));
    }

    public function recordResults(RecordLabResultsRequest $request, LabOrder $labOrder)
    {
        if (in_array($labOrder->status, ['completed', 'cancelled'], true)) {
            return response()->json(['message' => 'This order is already finalized.'], 422);
        }

        DB::transaction(function () use ($request, $labOrder) {
            foreach ($request->validated('items') as $item) {
                $labOrder->items()->whereKey($item['id'])->update([
                    'result_value' => $item['result_value'],
                    'result_flag' => $item['result_flag'] ?? null,
                    'result_notes' => $item['result_notes'] ?? null,
                    'resulted_at' => now(),
                    'resulted_by' => $request->user()->id,
                ]);
            }

            if ($labOrder->items()->whereNull('result_value')->doesntExist()) {
                $labOrder->update(['status' => 'completed']);
            }
        });

        return new LabOrderResource($labOrder->fresh(['patient', 'orderedBy', 'items.labTest', 'items.resultedBy']));
    }

    public function cancel(LabOrder $labOrder)
    {
        if ($labOrder->status === 'completed') {
            return response()->json(['message' => 'A completed order cannot be cancelled.'], 422);
        }

        $labOrder->update(['status' => 'cancelled']);

        return new LabOrderResource($labOrder->fresh(['patient', 'orderedBy', 'items.labTest']));
    }
}
