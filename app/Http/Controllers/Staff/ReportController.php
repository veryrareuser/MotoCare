<?php

namespace App\Http\Controllers\Staff;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderPart;
use App\Models\Sparepart;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Display workshop financial, operational, and inventory reports.
     */
    public function __invoke(Request $request): View
    {
        $tz = config('app.display_timezone');
        $now = CarbonImmutable::now($tz);

        $fromDate = $this->parseDate($request->query('from'), $now->startOfMonth(), $tz);
        $toDate = $this->parseDate($request->query('to'), $now, $tz);

        if ($fromDate->greaterThan($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $startUtc = $fromDate->startOfDay()->utc();
        $endUtc = $toDate->endOfDay()->utc();

        $paidPaymentsQuery = Payment::query()
            ->where('payment_status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$startUtc, $endUtc]);

        $cashRevenue = (float) (clone $paidPaymentsQuery)->sum('amount');
        $paymentCount = (clone $paidPaymentsQuery)->count();

        $revenueByMethod = (clone $paidPaymentsQuery)
            ->selectRaw('payment_method, COUNT(*) as total_count, SUM(amount) as total_amount')
            ->groupBy('payment_method')
            ->get()
            ->mapWithKeys(function ($row): array {
                $method = $row->payment_method instanceof PaymentMethod
                    ? $row->payment_method
                    : PaymentMethod::from((string) $row->payment_method);

                return [
                    $method->value => [
                        'label' => $method->label(),
                        'count' => (int) $row->total_count,
                        'amount' => (float) $row->total_amount,
                    ],
                ];
            });

        $finalizedInvoicesQuery = Invoice::query()
            ->whereNotNull('issued_at')
            ->whereBetween('issued_at', [$startUtc, $endUtc]);

        $invoicedTotal = (float) (clone $finalizedInvoicesQuery)->sum('total_amount');
        $invoicedCount = (clone $finalizedInvoicesQuery)->count();

        $outstandingReceivables = (float) Invoice::query()
            ->whereNotNull('issued_at')
            ->whereIn('payment_status', [InvoiceStatus::Unpaid, InvoiceStatus::PartiallyPaid])
            ->sum('remaining_amount');

        $serviceOrdersQuery = ServiceOrder::query()
            ->whereBetween('checked_in_at', [$startUtc, $endUtc]);

        $serviceVolume = (clone $serviceOrdersQuery)->count();
        $completedServiceVolume = (clone $serviceOrdersQuery)
            ->whereIn('status', ServiceOrderStatus::lockedCases())
            ->count();

        $serviceStatusCounts = (clone $serviceOrdersQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $sparepartUsage = ServiceOrderPart::query()
            ->whereHas('serviceOrder', function (Builder $query) use ($startUtc, $endUtc): void {
                $query->whereBetween('checked_in_at', [$startUtc, $endUtc]);
            })
            ->selectRaw('sparepart_id, SUM(quantity) as total_qty, SUM(quantity * unit_price_snapshot) as total_amount')
            ->groupBy('sparepart_id')
            ->with(['sparepart' => fn ($query) => $query->withTrashed()])
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $lowStockSpareparts = Sparepart::query()
            ->active()
            ->lowStock()
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->get();

        return view('staff.reports.index', [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'cashRevenue' => $cashRevenue,
            'paymentCount' => $paymentCount,
            'revenueByMethod' => $revenueByMethod,
            'invoicedTotal' => $invoicedTotal,
            'invoicedCount' => $invoicedCount,
            'outstandingReceivables' => $outstandingReceivables,
            'serviceVolume' => $serviceVolume,
            'completedServiceVolume' => $completedServiceVolume,
            'serviceStatusCounts' => $serviceStatusCounts,
            'sparepartUsage' => $sparepartUsage,
            'lowStockSpareparts' => $lowStockSpareparts,
        ]);
    }

    private function parseDate(mixed $value, CarbonImmutable $fallback, string $tz): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return CarbonImmutable::parse($value, $tz);
        }

        return $fallback;
    }
}
