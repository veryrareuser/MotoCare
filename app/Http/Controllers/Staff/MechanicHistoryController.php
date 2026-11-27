<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ServiceOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MechanicHistoryController extends Controller
{
    /**
     * Display completed service orders assigned to the authenticated mechanic.
     */
    public function __invoke(Request $request): View
    {
        $mechanic = $request->user();
        $search = $request->string('search')->trim()->toString();
        $date = $request->string('date')->trim()->toString();

        $baseQuery = ServiceOrder::query()
            ->whereIn('status', ServiceOrderStatus::lockedCases())
            ->whereHas('mechanicAssignments', function (Builder $query) use ($mechanic): void {
                $query->where('mechanic_id', $mechanic->getKey());
            });

        $serviceOrders = (clone $baseQuery)
            ->with([
                'customer',
                'motorcycle',
                'services',
                'parts',
            ])
            ->withCount(['services', 'parts'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('work_order_number', 'like', '%'.$search.'%')
                        ->orWhereHas('customer', fn (Builder $query) => $query->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('motorcycle', fn (Builder $query) => $query->where('license_plate', 'like', '%'.$search.'%'));
                });
            })
            ->when($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, function (Builder $query) use ($date): void {
                $tz = config('app.display_timezone');
                $start = CarbonImmutable::parse($date, $tz)->startOfDay()->utc();
                $end = CarbonImmutable::parse($date, $tz)->endOfDay()->utc();
                $query->whereBetween('completed_at', [$start, $end]);
            })
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $now = CarbonImmutable::now(config('app.display_timezone'));
        $todayStart = $now->startOfDay()->utc();
        $todayEnd = $now->endOfDay()->utc();
        $monthStart = $now->startOfMonth()->utc();
        $monthEnd = $now->endOfMonth()->utc();

        $totalCompleted = (clone $baseQuery)->count();
        $completedThisMonth = (clone $baseQuery)->whereBetween('completed_at', [$monthStart, $monthEnd])->count();
        $completedToday = (clone $baseQuery)->whereBetween('completed_at', [$todayStart, $todayEnd])->count();

        return view('staff.mechanic-history.index', [
            'serviceOrders' => $serviceOrders,
            'search' => $search,
            'date' => $date,
            'totalCompleted' => $totalCompleted,
            'completedThisMonth' => $completedThisMonth,
            'completedToday' => $completedToday,
        ]);
    }
}
