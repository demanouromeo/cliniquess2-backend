<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Delivery;
use App\Models\ImagingOrder;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function revenue(Request $request)
    {
        [$from, $to] = $this->range($request);

        $base = Payment::whereBetween('paid_at', [$from, $to]);

        $totalAmount = (int) (clone $base)->sum('amount');
        $totalCount = (clone $base)->count();

        $byMethod = (clone $base)->selectRaw('method, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('method')
            ->get()
            ->map(fn ($r) => ['method' => $r->method, 'total' => (int) $r->total, 'count' => (int) $r->count])
            ->values();

        $byDay = (clone $base)->selectRaw("DATE_FORMAT(paid_at, '%Y-%m-%d') as day, SUM(amount) as total, COUNT(*) as count")
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $rows = $this->dayBuckets($from, $to)->map(fn ($day) => [
            'date' => $day,
            'total' => (int) ($byDay[$day]->total ?? 0),
            'count' => (int) ($byDay[$day]->count ?? 0),
        ])->values()->all();

        if ($export = $request->query('export')) {
            $headers = ['Date', 'Total (FCFA)', 'Paiements'];
            $exportRows = array_map(fn ($r) => array_values($r), $rows);

            $summaryLines = ['Total encaissé' => $this->money($totalAmount), 'Nombre de paiements' => $totalCount];
            foreach ($byMethod as $m) {
                $summaryLines[ucfirst(str_replace('_', ' ', $m['method']))] = $this->money($m['total'])." ({$m['count']})";
            }

            return $export === 'pdf'
                ? $this->exportPdf('Rapport de revenus', $from, $to, $summaryLines, $headers, $exportRows)
                : $this->exportCsv('revenus', $from, $to, $headers, $exportRows);
        }

        return response()->json([
            'summary' => ['total_amount' => $totalAmount, 'payment_count' => $totalCount, 'by_method' => $byMethod],
            'rows' => $rows,
        ]);
    }

    public function patients(Request $request)
    {
        [$from, $to] = $this->range($request);

        $base = Patient::whereBetween('created_at', [$from, $to]);

        $total = (clone $base)->count();
        $bySex = (clone $base)->selectRaw('sex, COUNT(*) as count')->groupBy('sex')->pluck('count', 'sex');

        $rows = (clone $base)->orderByDesc('created_at')->get()->map(fn ($p) => [
            'patient_number' => $p->patient_number,
            'full_name' => $p->full_name,
            'sex' => $p->sex,
            'phone' => $p->phone,
            'created_at' => $p->created_at,
        ])->all();

        if ($export = $request->query('export')) {
            $headers = ['N° patient', 'Nom complet', 'Sexe', 'Téléphone', "Date d'inscription"];
            $exportRows = array_map(fn ($r) => [
                $r['patient_number'], $r['full_name'], $r['sex'], $r['phone'],
                optional($r['created_at'])->format('d/m/Y'),
            ], $rows);
            $summaryLines = [
                'Total inscriptions' => $total,
                'Hommes' => (int) ($bySex['M'] ?? 0),
                'Femmes' => (int) ($bySex['F'] ?? 0),
            ];

            return $export === 'pdf'
                ? $this->exportPdf('Rapport patients', $from, $to, $summaryLines, $headers, $exportRows)
                : $this->exportCsv('patients', $from, $to, $headers, $exportRows);
        }

        return response()->json([
            'summary' => ['total' => $total, 'male' => (int) ($bySex['M'] ?? 0), 'female' => (int) ($bySex['F'] ?? 0)],
            'rows' => $rows,
        ]);
    }

    public function appointments(Request $request)
    {
        [$from, $to] = $this->range($request);

        $base = Appointment::whereBetween('scheduled_at', [$from, $to]);

        $byStatus = (clone $base)->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');

        $rows = (clone $base)->with(['patient', 'doctor'])->orderByDesc('scheduled_at')->get()->map(fn ($a) => [
            'patient_name' => $a->patient?->full_name,
            'doctor_name' => $a->doctor?->name,
            'scheduled_at' => $a->scheduled_at,
            'status' => $a->status,
            'reason' => $a->reason,
        ])->all();

        if ($export = $request->query('export')) {
            $headers = ['Patient', 'Médecin', 'Date', 'Statut', 'Motif'];
            $exportRows = array_map(fn ($r) => [
                $r['patient_name'], $r['doctor_name'], optional($r['scheduled_at'])->format('d/m/Y H:i'),
                $r['status'], $r['reason'],
            ], $rows);
            $summaryLines = collect($byStatus)->mapWithKeys(fn ($count, $status) => [ucfirst($status) => $count])->all();

            return $export === 'pdf'
                ? $this->exportPdf('Rapport des rendez-vous', $from, $to, $summaryLines, $headers, $exportRows)
                : $this->exportCsv('rendez-vous', $from, $to, $headers, $exportRows);
        }

        return response()->json([
            'summary' => ['by_status' => $byStatus],
            'rows' => $rows,
        ]);
    }

    public function clinicalActivity(Request $request)
    {
        [$from, $to] = $this->range($request);

        $consultations = Consultation::whereBetween('visit_date', [$from, $to])->count();
        $admissions = Admission::whereBetween('admitted_at', [$from, $to])->count();
        $deliveries = Delivery::whereBetween('delivery_date', [$from, $to])->count();
        $labOrders = LabOrder::whereBetween('ordered_at', [$from, $to])->count();
        $imagingOrders = ImagingOrder::whereBetween('ordered_at', [$from, $to])->count();
        $prescriptions = Prescription::whereBetween('prescribed_at', [$from, $to])->count();

        $consultationsByDay = Consultation::whereBetween('visit_date', [$from, $to])
            ->selectRaw("DATE_FORMAT(visit_date, '%Y-%m-%d') as day, COUNT(*) as c")->groupBy('day')->pluck('c', 'day');
        $admissionsByDay = Admission::whereBetween('admitted_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(admitted_at, '%Y-%m-%d') as day, COUNT(*) as c")->groupBy('day')->pluck('c', 'day');
        $labByDay = LabOrder::whereBetween('ordered_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(ordered_at, '%Y-%m-%d') as day, COUNT(*) as c")->groupBy('day')->pluck('c', 'day');
        $imagingByDay = ImagingOrder::whereBetween('ordered_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(ordered_at, '%Y-%m-%d') as day, COUNT(*) as c")->groupBy('day')->pluck('c', 'day');

        $rows = $this->dayBuckets($from, $to)->map(fn ($day) => [
            'date' => $day,
            'consultations' => (int) ($consultationsByDay[$day] ?? 0),
            'admissions' => (int) ($admissionsByDay[$day] ?? 0),
            'lab_orders' => (int) ($labByDay[$day] ?? 0),
            'imaging_orders' => (int) ($imagingByDay[$day] ?? 0),
        ])->values()->all();

        if ($export = $request->query('export')) {
            $headers = ['Date', 'Consultations', 'Admissions', 'Analyses labo', 'Examens imagerie'];
            $exportRows = array_map(fn ($r) => array_values($r), $rows);
            $summaryLines = [
                'Consultations' => $consultations,
                'Admissions' => $admissions,
                'Accouchements' => $deliveries,
                'Analyses labo' => $labOrders,
                'Examens imagerie' => $imagingOrders,
                'Prescriptions' => $prescriptions,
            ];

            return $export === 'pdf'
                ? $this->exportPdf("Rapport d'activité clinique", $from, $to, $summaryLines, $headers, $exportRows)
                : $this->exportCsv('activite-clinique', $from, $to, $headers, $exportRows);
        }

        return response()->json([
            'summary' => [
                'consultations' => $consultations,
                'admissions' => $admissions,
                'deliveries' => $deliveries,
                'lab_orders' => $labOrders,
                'imaging_orders' => $imagingOrders,
                'prescriptions' => $prescriptions,
            ],
            'rows' => $rows,
        ]);
    }

    public function inventory(Request $request)
    {
        [$from, $to] = $this->range($request);

        $base = StockMovement::whereBetween('created_at', [$from, $to]);

        $totalIn = (int) (clone $base)->whereIn('type', ['purchase_in', 'adjustment_in'])->sum('quantity');
        $totalOut = (int) (clone $base)->whereIn('type', ['dispense_out', 'adjustment_out'])->sum('quantity');
        $medicationsMoved = (clone $base)->distinct('medication_id')->count('medication_id');

        $rows = (clone $base)->with('medication')
            ->selectRaw('medication_id, type, SUM(quantity) as total_quantity, COUNT(*) as movement_count')
            ->groupBy('medication_id', 'type')
            ->get()
            ->map(fn ($r) => [
                'medication' => $r->medication?->name,
                'type' => $r->type,
                'total_quantity' => (int) $r->total_quantity,
                'movement_count' => (int) $r->movement_count,
            ])
            ->sortBy('medication')
            ->values()
            ->all();

        if ($export = $request->query('export')) {
            $headers = ['Médicament', 'Type', 'Quantité totale', 'Mouvements'];
            $exportRows = array_map(fn ($r) => array_values($r), $rows);
            $summaryLines = [
                'Total entrées' => $totalIn,
                'Total sorties' => $totalOut,
                'Médicaments concernés' => $medicationsMoved,
            ];

            return $export === 'pdf'
                ? $this->exportPdf('Rapport de stock', $from, $to, $summaryLines, $headers, $exportRows)
                : $this->exportCsv('stock', $from, $to, $headers, $exportRows);
        }

        return response()->json([
            'summary' => ['total_in' => $totalIn, 'total_out' => $totalOut, 'medications_moved' => $medicationsMoved],
            'rows' => $rows,
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : Carbon::now()->startOfMonth();
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : Carbon::now()->endOfDay();

        return [$from, $to];
    }

    private function dayBuckets(Carbon $from, Carbon $to): Collection
    {
        $days = collect();
        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        while ($cursor->lte($end)) {
            $days->push($cursor->format('Y-m-d'));
            $cursor->addDay();
        }

        return $days;
    }

    private function money(int $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }

    private function exportCsv(string $slug, Carbon $from, Carbon $to, array $headers, array $rows)
    {
        $filename = "{$slug}-{$from->format('Y-m-d')}-a-{$to->format('Y-m-d')}.csv";

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportPdf(string $title, Carbon $from, Carbon $to, array $summary, array $headers, array $rows)
    {
        return Pdf::loadView('pdf.report', [
            'title' => $title,
            'from' => $from->format('d/m/Y'),
            'to' => $to->format('d/m/Y'),
            'summary' => $summary,
            'headers' => $headers,
            'rows' => $rows,
        ])->download(Str::slug($title).'.pdf');
    }
}
