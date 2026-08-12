<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RecordImagingResultsRequest;
use App\Http\Requests\Api\StoreImagingOrderRequest;
use App\Http\Resources\ImagingOrderResource;
use App\Models\ImagingOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImagingOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = ImagingOrder::with(['patient', 'orderedBy', 'items']);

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

        $imagingOrders = $query->orderByDesc('ordered_at')->paginate($request->integer('per_page', 20));

        return ImagingOrderResource::collection($imagingOrders);
    }

    public function store(StoreImagingOrderRequest $request)
    {
        $imagingOrder = DB::transaction(function () use ($request) {
            $imagingOrder = ImagingOrder::create([
                'patient_id' => $request->validated('patient_id'),
                'consultation_id' => $request->validated('consultation_id'),
                'ordered_by' => $request->user()->id,
                'status' => 'ordered',
                'ordered_at' => $request->input('ordered_at', now()),
            ]);

            $imagingOrder->items()->createMany(
                collect($request->validated('imaging_exam_ids'))->map(fn ($examId) => ['imaging_exam_id' => $examId])
            );

            return $imagingOrder;
        });

        return new ImagingOrderResource($imagingOrder->load(['patient', 'orderedBy', 'items.imagingExam']));
    }

    public function show(ImagingOrder $imagingOrder)
    {
        return new ImagingOrderResource($imagingOrder->load(['patient', 'orderedBy', 'items.imagingExam', 'items.resultedBy']));
    }

    public function recordResults(RecordImagingResultsRequest $request, ImagingOrder $imagingOrder)
    {
        if (in_array($imagingOrder->status, ['completed', 'cancelled'], true)) {
            return response()->json(['message' => 'This order is already finalized.'], 422);
        }

        $item = $imagingOrder->items()->findOrFail($request->validated('item_id'));

        DB::transaction(function () use ($request, $imagingOrder, $item) {
            $attachmentPath = $item->attachment_path;
            if ($request->hasFile('attachment')) {
                $attachmentPath = $request->file('attachment')->store('imaging-reports', 'public');
            }

            $item->update([
                'report_text' => $request->validated('report_text'),
                'attachment_path' => $attachmentPath,
                'resulted_at' => now(),
                'resulted_by' => $request->user()->id,
            ]);

            if ($imagingOrder->items()->whereNull('resulted_at')->doesntExist()) {
                $imagingOrder->update(['status' => 'completed']);
            }
        });

        return new ImagingOrderResource($imagingOrder->fresh(['patient', 'orderedBy', 'items.imagingExam', 'items.resultedBy']));
    }

    public function cancel(ImagingOrder $imagingOrder)
    {
        if ($imagingOrder->status === 'completed') {
            return response()->json(['message' => 'A completed order cannot be cancelled.'], 422);
        }

        $imagingOrder->update(['status' => 'cancelled']);

        return new ImagingOrderResource($imagingOrder->fresh(['patient', 'orderedBy', 'items.imagingExam']));
    }
}
