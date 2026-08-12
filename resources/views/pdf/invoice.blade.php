<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #1f2937; }
        .header { margin-bottom: 20px; border-bottom: 2px solid #17803f; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #17803f; font-size: 18px; }
        .header p { margin: 2px 0; font-size: 11px; color: #4b5563; }
        .title { text-align: right; }
        .title h2 { margin: 0; font-size: 16px; }
        .title p { margin: 2px 0; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 6px 8px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 11px; }
        th { background: #f9fafb; text-transform: uppercase; font-size: 10px; color: #6b7280; }
        .text-right { text-align: right; }
        .totals { width: 260px; margin-left: auto; margin-top: 10px; }
        .totals td { border: none; padding: 3px 8px; }
        .totals .grand { font-weight: bold; border-top: 1px solid #1f2937; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; }
        .footer { margin-top: 30px; font-size: 10px; color: #6b7280; text-align: center; }
        .section-title { font-size: 12px; font-weight: bold; margin-top: 20px; }
    </style>
</head>
<body>
    <table style="border: none;">
        <tr>
            <td style="border: none; width: 60%;">
                <div class="header">
                    <h1>Cliniques Sainte Sylvie</h1>
                    <p>Yaound&eacute;, Cameroun</p>
                    <p>cliniquess@gmail.com &middot; +237 675 527 145</p>
                </div>
            </td>
            <td style="border: none; width: 40%;" class="title">
                <h2>Facture {{ $invoice->invoice_number }}</h2>
                <p>{{ $invoice->created_at?->format('d/m/Y') }}</p>
                <p>{{ ucfirst($invoice->status) }}</p>
            </td>
        </tr>
    </table>

    <p><strong>Patient :</strong> {{ $invoice->patient->full_name }}
        @if($invoice->patient->patient_number) ({{ $invoice->patient->patient_number }}) @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="text-right">Qt&eacute;</th>
                <th class="text-right">Prix unitaire</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 0, ',', ' ') }} FCFA</td>
                    <td class="text-right">{{ number_format($item->total, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Sous-total</td><td class="text-right">{{ number_format($invoice->subtotal, 0, ',', ' ') }} FCFA</td></tr>
        <tr><td>Remise</td><td class="text-right">{{ number_format($invoice->discount, 0, ',', ' ') }} FCFA</td></tr>
        <tr class="grand"><td>Total</td><td class="text-right">{{ number_format($invoice->total, 0, ',', ' ') }} FCFA</td></tr>
        <tr><td>Pay&eacute;</td><td class="text-right">{{ number_format($invoice->amount_paid, 0, ',', ' ') }} FCFA</td></tr>
        <tr><td>Solde d&ucirc;</td><td class="text-right">{{ number_format($invoice->balanceDue(), 0, ',', ' ') }} FCFA</td></tr>
    </table>

    @if($invoice->payments->isNotEmpty())
        <div class="section-title">Historique des paiements</div>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>M&eacute;thode</th>
                    <th>R&eacute;f&eacute;rence</th>
                    <th>Re&ccedil;u par</th>
                    <th class="text-right">Montant</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->payments as $payment)
                    <tr>
                        <td>{{ $payment->paid_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ ucfirst($payment->method) }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td>{{ $payment->receiver?->name ?: '—' }}</td>
                        <td class="text-right">{{ number_format($payment->amount, 0, ',', ' ') }} FCFA</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Cliniques Sainte Sylvie &middot; cliniquess@gmail.com &middot; +237 675 527 145
    </div>
</body>
</html>
