<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with('patient');

        if ($patientId = $request->query('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($p) use ($search) {
                        $p->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        $invoices = $query->orderByDesc('id')->paginate($request->integer('per_page', 20));

        return InvoiceResource::collection($invoices);
    }

    public function store(StoreInvoiceRequest $request)
    {
        $invoice = DB::transaction(function () use ($request) {
            $subtotal = 0;
            $items = collect($request->validated('items'))->map(function ($item) use (&$subtotal) {
                $total = $item['quantity'] * $item['unit_price'];
                $subtotal += $total;

                return $item + ['total' => $total];
            });

            $discount = $request->integer('discount', 0);
            $total = max(0, $subtotal - $discount);

            $invoiceNumber = 'INV-'.now()->format('Ymd').'-'.str_pad((string) ((int) Invoice::max('id') + 1), 5, '0', STR_PAD_LEFT);

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'patient_id' => $request->validated('patient_id'),
                'consultation_id' => $request->validated('consultation_id'),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'amount_paid' => 0,
                'status' => 'unpaid',
                'created_by' => $request->user()->id,
            ]);

            $invoice->items()->createMany($items->toArray());

            return $invoice;
        });

        return new InvoiceResource($invoice->load(['patient', 'items', 'payments']));
    }

    public function show(Invoice $invoice)
    {
        return new InvoiceResource($invoice->load(['patient', 'items', 'payments.receiver']));
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->update(['status' => 'cancelled']);

        return response()->noContent();
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['patient', 'items', 'payments.receiver']);

        return Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->download("invoice-{$invoice->invoice_number}.pdf");
    }
}
