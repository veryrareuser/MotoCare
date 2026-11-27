<?php

namespace App\Http\Controllers\Staff;

use App\Actions\Inventory\RecordStockMovement;
use App\Enums\InventoryMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\GlobalStockMovementRequest;
use App\Http\Requests\StockMovementRequest;
use App\Models\InventoryMovement;
use App\Models\Sparepart;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    /**
     * Display the global stock movement ledger.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $movementType = InventoryMovementType::tryFrom($request->string('movement_type')->toString());
        $date = $request->string('date')->trim()->toString();

        $movements = InventoryMovement::query()
            ->with(['sparepart' => fn ($query) => $query->withTrashed(), 'performedBy'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('notes', 'like', '%'.$search.'%')
                        ->orWhereHas('sparepart', function (Builder $query) use ($search): void {
                            $query->withTrashed()
                                ->where('name', 'like', '%'.$search.'%')
                                ->orWhere('sku', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($movementType !== null, fn (Builder $query) => $query->where('movement_type', $movementType))
            ->when($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, function (Builder $query) use ($date): void {
                $tz = config('app.display_timezone');
                $start = CarbonImmutable::parse($date, $tz)->startOfDay()->utc();
                $end = CarbonImmutable::parse($date, $tz)->endOfDay()->utc();
                $query->whereBetween('created_at', [$start, $end]);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $todayTz = CarbonImmutable::now(config('app.display_timezone'));
        $todayStart = $todayTz->startOfDay()->utc();
        $todayEnd = $todayTz->endOfDay()->utc();

        $todayInCount = InventoryMovement::query()
            ->where('movement_type', InventoryMovementType::In)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $todayOutCount = InventoryMovement::query()
            ->where('movement_type', InventoryMovementType::Out)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $lowStockCount = Sparepart::query()->active()->lowStock()->count();

        return view('staff.stock-movements.index', [
            'movements' => $movements,
            'search' => $search,
            'movementType' => $movementType,
            'date' => $date,
            'todayInCount' => $todayInCount,
            'todayOutCount' => $todayOutCount,
            'lowStockCount' => $lowStockCount,
        ]);
    }

    /**
     * Show the global stock-in and adjustment form.
     */
    public function create(Request $request): View
    {
        $spareparts = Sparepart::query()
            ->active()
            ->orderBy('name')
            ->get();

        $selectedSparepartId = $request->integer('sparepart_id') ?: null;

        $recentMovements = InventoryMovement::query()
            ->with(['sparepart' => fn ($query) => $query->withTrashed(), 'performedBy'])
            ->whereIn('movement_type', InventoryMovementType::manualCases())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('staff.stock-movements.create', [
            'spareparts' => $spareparts,
            'selectedSparepartId' => $selectedSparepartId,
            'recentMovements' => $recentMovements,
        ]);
    }

    /**
     * Store a manual stock movement from the global stock-in screen.
     */
    public function storeGlobal(
        GlobalStockMovementRequest $request,
        RecordStockMovement $recordStockMovement,
    ): RedirectResponse {
        $sparepart = Sparepart::query()->findOrFail($request->integer('sparepart_id'));
        $type = InventoryMovementType::from($request->string('movement_type')->toString());
        $increases = $request->string('direction')->toString() !== 'decrease';

        $movement = $recordStockMovement->handle(
            $sparepart,
            $type,
            (float) $request->float('quantity'),
            $request->user(),
            $request->string('notes')->trim()->toString() ?: null,
            $increases,
        );

        return redirect()
            ->route('staff.stock-in.create', ['sparepart_id' => $sparepart->getKey()])
            ->with('success', 'Stok '.$sparepart->name.' diperbarui menjadi '.number_format((float) $movement->quantity_after, 0, ',', '.').' '.$sparepart->unit.'.');
    }

    /**
     * Post a manual stock movement for the sparepart.
     */
    public function store(
        StockMovementRequest $request,
        Sparepart $sparepart,
        RecordStockMovement $recordStockMovement,
    ): RedirectResponse {
        $type = InventoryMovementType::from($request->string('movement_type')->toString());
        $increases = $request->string('direction')->toString() !== 'decrease';

        $movement = $recordStockMovement->handle(
            $sparepart,
            $type,
            (float) $request->float('quantity'),
            $request->user(),
            $request->string('notes')->trim()->toString() ?: null,
            $increases,
        );

        return redirect()
            ->route('staff.spareparts.show', $sparepart)
            ->with('success', 'Stok diperbarui menjadi '.$movement->quantity_after.' '.$sparepart->unit.'.');
    }
}
