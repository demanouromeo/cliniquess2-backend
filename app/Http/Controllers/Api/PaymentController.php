<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePaymentRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Invoice $invoice)
    {
        if ($invoice->status === 'cancelled') {
            return response()->json(['message' => 'Cannot record a payment on a cancelled invoice.'], 422);
        }

        $amount = $request->integer('amount');

        if ($amount > $invoice->balanceDue()) {
            return response()->json(['message' => 'Payment amount exceeds the remaining balance due.'], 422);
        }

        DB::transaction(function () use ($request, $invoice, $amount) {
            $invoice->payments()->create([
                'amount' => $amount,
                'method' => $request->validated('method'),
                'reference' => $request->validated('reference'),
                'paid_at' => $request->input('paid_at', now()),
                'received_by' => $request->user()->id,
            ]);

            $invoice->amount_paid += $amount;
            $invoice->status = $invoice->amount_paid >= $invoice->total ? 'paid' : 'partial';
            $invoice->save();
        });

        return new InvoiceResource($invoice->fresh(['patient', 'items', 'payments.receiver']));
    }
}
