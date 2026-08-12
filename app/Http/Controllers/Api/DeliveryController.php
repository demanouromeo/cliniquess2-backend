<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDeliveryRequest;
use App\Http\Resources\DeliveryResource;
use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $query = Delivery::with(['patient', 'attendedBy', 'newborns']);

        if ($patientId = $request->query('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($search = $request->query('search')) {
            $query->whereHas('patient', function ($p) use ($search) {
                $p->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $deliveries = $query->orderByDesc('delivery_date')->paginate($request->integer('per_page', 20));

        return DeliveryResource::collection($deliveries);
    }

    public function store(StoreDeliveryRequest $request)
    {
        $delivery = DB::transaction(function () use ($request) {
            $delivery = Delivery::create([
                'patient_id' => $request->validated('patient_id'),
                'admission_id' => $request->validated('admission_id'),
                'delivery_date' => $request->input('delivery_date', now()),
                'mode' => $request->validated('mode'),
                'outcome' => $request->validated('outcome'),
                'complications' => $request->validated('complications'),
                'attended_by' => $request->validated('attended_by'),
                'notes' => $request->validated('notes'),
                'created_by' => $request->user()->id,
            ]);

            $delivery->newborns()->createMany(
                collect($request->validated('newborns') ?? [])->map(fn ($newborn) => [
                    'first_name' => $newborn['first_name'] ?? null,
                    'sex' => $newborn['sex'],
                    'birth_weight_grams' => $newborn['birth_weight_grams'] ?? null,
                    'apgar_score_1min' => $newborn['apgar_score_1min'] ?? null,
                    'apgar_score_5min' => $newborn['apgar_score_5min'] ?? null,
                    'status' => $newborn['status'] ?? 'alive',
                ])
            );

            return $delivery;
        });

        return new DeliveryResource($delivery->load(['patient', 'attendedBy', 'newborns']));
    }

    public function show(Delivery $delivery)
    {
        return new DeliveryResource($delivery->load(['patient', 'admission', 'attendedBy', 'creator', 'newborns']));
    }
}
