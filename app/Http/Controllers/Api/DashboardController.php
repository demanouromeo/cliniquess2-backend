<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Delivery;
use App\Models\ImagingOrder;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Ward;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const MONTHS = 12;

    public function __invoke()
    {
        $today = Carbon::today();

        return response()->json([
            'patients_total' => Patient::count(),
            'appointments_today' => Appointment::whereDate('scheduled_at', $today)->count(),
            'appointments_upcoming' => Appointment::where('scheduled_at', '>=', now())
                ->where('status', 'scheduled')
                ->count(),
            'revenue_today' => (int) Invoice::whereDate('created_at', $today)->sum('amount_paid'),
            'invoices_unpaid' => Invoice::whereIn('status', ['unpaid', 'partial'])->count(),
            'beds_total' => Bed::count(),
            'beds_occupied' => Bed::where('status', 'occupied')->count(),
            'admissions_active' => Admission::where('status', 'active')->count(),
            'deliveries_this_month' => Delivery::whereMonth('delivery_date', $today->month)
                ->whereYear('delivery_date', $today->year)
                ->count(),
            'lab_orders_pending' => LabOrder::whereIn('status', ['ordered', 'collected'])->count(),
            'imaging_orders_pending' => ImagingOrder::where('status', 'ordered')->count(),
            'medications_low_stock' => Medication::where('is_active', true)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->count(),
            'next_appointments' => Appointment::with(['patient', 'doctor'])
                ->where('scheduled_at', '>=', now())
                ->where('status', '!=', 'cancelled')
                ->orderBy('scheduled_at')
                ->limit(5)
                ->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'patient_name' => $a->patient->full_name,
                    'doctor_name' => $a->doctor->name,
                    'scheduled_at' => $a->scheduled_at,
                    'status' => $a->status,
                ]),
            'charts' => [
                'patients_monthly' => $this->patientsMonthly(),
                'appointments_monthly' => $this->appointmentsMonthly(),
                'revenue_monthly' => $this->revenueMonthly(),
                'beds_by_ward' => $this->bedsByWard(),
                'admissions_deliveries_monthly' => $this->admissionsDeliveriesMonthly(),
                'lab_imaging_monthly' => $this->labImagingMonthly(),
                'medications_stock' => $this->medicationsStock(),
            ],
        ]);
    }

    /** Ascending "Y-m" keys for the trailing N months, including the current one. */
    private function monthBuckets(int $months = self::MONTHS): Collection
    {
        return collect(range($months - 1, 0))->map(
            fn ($i) => Carbon::now()->startOfMonth()->subMonths($i)->format('Y-m')
        );
    }

    private function monthsSince(int $months = self::MONTHS): Carbon
    {
        return Carbon::now()->startOfMonth()->subMonths($months - 1);
    }

    private function patientsMonthly(): array
    {
        $counts = Patient::where('created_at', '>=', $this->monthsSince())
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as c")
            ->groupBy('ym')
            ->pluck('c', 'ym');

        return $this->monthBuckets()->map(fn ($ym) => [
            'month' => $ym,
            'count' => (int) ($counts[$ym] ?? 0),
        ])->values()->all();
    }

    private function appointmentsMonthly(): array
    {
        $rows = Appointment::where('scheduled_at', '>=', $this->monthsSince())
            ->selectRaw("DATE_FORMAT(scheduled_at, '%Y-%m') as ym, status, COUNT(*) as c")
            ->groupBy('ym', 'status')
            ->get()
            ->groupBy('ym');

        return $this->monthBuckets()->map(function ($ym) use ($rows) {
            $byStatus = collect($rows->get($ym, []))->pluck('c', 'status');

            return [
                'month' => $ym,
                'completed' => (int) ($byStatus['completed'] ?? 0),
                'cancelled' => (int) ($byStatus['cancelled'] ?? 0),
                'no_show' => (int) ($byStatus['no_show'] ?? 0),
                'scheduled' => (int) ($byStatus['scheduled'] ?? 0) + (int) ($byStatus['confirmed'] ?? 0),
            ];
        })->values()->all();
    }

    private function revenueMonthly(): array
    {
        $sums = Payment::where('paid_at', '>=', $this->monthsSince())
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        return $this->monthBuckets()->map(fn ($ym) => [
            'month' => $ym,
            'amount' => (int) ($sums[$ym] ?? 0),
        ])->values()->all();
    }

    private function bedsByWard(): array
    {
        return Ward::withCount([
            'beds as available_count' => fn ($q) => $q->where('status', 'available'),
            'beds as occupied_count' => fn ($q) => $q->where('status', 'occupied'),
        ])->orderBy('name')->get()->map(fn ($w) => [
            'ward' => $w->name,
            'available' => $w->available_count,
            'occupied' => $w->occupied_count,
        ])->all();
    }

    private function admissionsDeliveriesMonthly(): array
    {
        $admissions = Admission::where('admitted_at', '>=', $this->monthsSince())
            ->selectRaw("DATE_FORMAT(admitted_at, '%Y-%m') as ym, COUNT(*) as c")
            ->groupBy('ym')
            ->pluck('c', 'ym');

        $deliveries = Delivery::where('delivery_date', '>=', $this->monthsSince())
            ->selectRaw("DATE_FORMAT(delivery_date, '%Y-%m') as ym, COUNT(*) as c")
            ->groupBy('ym')
            ->pluck('c', 'ym');

        return $this->monthBuckets()->map(fn ($ym) => [
            'month' => $ym,
            'admissions' => (int) ($admissions[$ym] ?? 0),
            'deliveries' => (int) ($deliveries[$ym] ?? 0),
        ])->values()->all();
    }

    private function labImagingMonthly(): array
    {
        $lab = LabOrder::where('ordered_at', '>=', $this->monthsSince())
            ->selectRaw("DATE_FORMAT(ordered_at, '%Y-%m') as ym, COUNT(*) as c")
            ->groupBy('ym')
            ->pluck('c', 'ym');

        $imaging = ImagingOrder::where('ordered_at', '>=', $this->monthsSince())
            ->selectRaw("DATE_FORMAT(ordered_at, '%Y-%m') as ym, COUNT(*) as c")
            ->groupBy('ym')
            ->pluck('c', 'ym');

        return $this->monthBuckets()->map(fn ($ym) => [
            'month' => $ym,
            'lab_orders' => (int) ($lab[$ym] ?? 0),
            'imaging_orders' => (int) ($imaging[$ym] ?? 0),
        ])->values()->all();
    }

    private function medicationsStock(): array
    {
        return Medication::where('is_active', true)
            ->orderByRaw('CAST(stock_quantity AS SIGNED) - CAST(low_stock_threshold AS SIGNED) asc')
            ->limit(8)
            ->get(['name', 'stock_quantity', 'low_stock_threshold'])
            ->map(fn ($m) => [
                'name' => $m->name,
                'stock_quantity' => $m->stock_quantity,
                'low_stock_threshold' => $m->low_stock_threshold,
            ])
            ->all();
    }
}
