<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DispensePrescriptionRequest;
use App\Http\Requests\Api\StorePrescriptionRequest;
use App\Http\Resources\PrescriptionResource;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Prescription::with(['patient', 'prescribedBy', 'items.medication']);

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

        $prescriptions = $query->orderByDesc('prescribed_at')->paginate($request->integer('per_page', 20));

        return PrescriptionResource::collection($prescriptions);
    }

    public function store(StorePrescriptionRequest $request)
    {
        $prescription = DB::transaction(function () use ($request) {
            $prescription = Prescription::create([
                'patient_id' => $request->validated('patient_id'),
                'consultation_id' => $request->validated('consultation_id'),
                'prescribed_by' => $request->user()->id,
                'status' => 'pending',
                'prescribed_at' => $request->input('prescribed_at', now()),
                'notes' => $request->validated('notes'),
            ]);

            $prescription->items()->createMany(
                collect($request->validated('items'))->map(fn ($item) => [
                    'medication_id' => $item['medication_id'],
                    'dosage' => $item['dosage'] ?? null,
                    'quantity_prescribed' => $item['quantity_prescribed'],
                ])
            );

            return $prescription;
        });

        return new PrescriptionResource($prescription->load(['patient', 'prescribedBy', 'items.medication']));
    }

    public function show(Prescription $prescription)
    {
        return new PrescriptionResource($prescription->load(['patient', 'prescribedBy', 'items.medication']));
    }

    public function cancel(Prescription $prescription)
    {
        if ($prescription->status === 'dispensed') {
            return response()->json(['message' => 'A fully dispensed prescription cannot be cancelled.'], 422);
        }

        $prescription->update(['status' => 'cancelled']);

        return new PrescriptionResource($prescription->fresh(['patient', 'prescribedBy', 'items.medication']));
    }

    public function dispense(DispensePrescriptionRequest $request, Prescription $prescription)
    {
        if (in_array($prescription->status, ['dispensed', 'cancelled'], true)) {
            return response()->json(['message' => 'This prescription is already finalized.'], 422);
        }

        $items = $prescription->items()->with('medication')->get()->keyBy('id');

        foreach ($request->validated('items') as $requested) {
            $item = $items->get($requested['id']);

            if (! $item) {
                return response()->json(['message' => 'Invalid prescription item.'], 422);
            }

            if ($requested['quantity'] > $item->quantityRemaining()) {
                return response()->json(['message' => "Quantity exceeds what remains to dispense for {$item->medication->name}."], 422);
            }

            if ($requested['quantity'] > $item->medication->stock_quantity) {
                return response()->json(['message' => "Insufficient stock for {$item->medication->name}."], 422);
            }
        }

        DB::transaction(function () use ($request, $prescription, $items) {
            foreach ($request->validated('items') as $requested) {
                $item = $items->get($requested['id']);
                $quantity = $requested['quantity'];

                $item->medication->stockMovements()->create([
                    'type' => 'dispense_out',
                    'quantity' => $quantity,
                    'prescription_item_id' => $item->id,
                    'created_by' => $request->user()->id,
                ]);

                $item->medication->update([
                    'stock_quantity' => $item->medication->stock_quantity - $quantity,
                ]);

                $item->update([
                    'quantity_dispensed' => $item->quantity_dispensed + $quantity,
                ]);
            }

            $freshItems = $prescription->items()->get();
            $allDispensed = $freshItems->every(fn ($item) => $item->quantity_dispensed >= $item->quantity_prescribed);
            $prescription->update([
                'status' => $allDispensed ? 'dispensed' : 'partially_dispensed',
            ]);
        });

        return new PrescriptionResource($prescription->fresh(['patient', 'prescribedBy', 'items.medication']));
    }
}
