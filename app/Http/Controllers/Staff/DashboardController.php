<?php

namespace App\Http\Controllers\Staff;

use App\Enums\BookingStatus;
use App\Enums\InventoryMovementType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceOrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\Sparepart;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $role = $user->role;

        return view('staff.dashboard', [
            'role' => $role,
            'metrics' => $this->metricsFor($role, $user),
            'activities' => $this->activitiesFor($role, $user),
            'quickActions' => $this->quickActionsFor($role),
        ]);
    }

    /**
     * @return list<array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    private function metricsFor(UserRole $role, User $user): array
    {
        $tz = config('app.display_timezone');
        $today = CarbonImmutable::now($tz);
        $todayStart = $today->startOfDay()->utc();
        $todayEnd = $today->endOfDay()->utc();

        return match ($role) {
            UserRole::Admin => $this->adminMetrics($today, $todayStart, $todayEnd),
            UserRole::Mechanic => $this->mechanicMetrics($user, $todayStart, $todayEnd),
            UserRole::InventoryStaff => $this->inventoryMetrics($todayStart, $todayEnd),
            UserRole::Cashier => $this->cashierMetrics($todayStart, $todayEnd),
            UserRole::Owner => $this->ownerMetrics($todayStart, $todayEnd),
            default => [],
        };
    }

    /**
     * @return list<array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    private function adminMetrics(CarbonImmutable $today, CarbonImmutable $todayStart, CarbonImmutable $todayEnd): array
    {
        $todayBookings = Booking::query()->whereDate('queue_date', $today->toDateString())->count();
        $activeOrders = ServiceOrder::query()->active()->count();
        $waitingCheckIn = Booking::query()
            ->whereDate('queue_date', $today->toDateString())
            ->where('status', BookingStatus::Confirmed)
            ->count();
        $lowStock = Sparepart::query()->active()->lowStock()->count();

        return [
            ['label' => 'Antrean Hari Ini', 'value' => (string) $todayBookings, 'hint' => $todayBookings === 0 ? 'Belum ada antrean' : 'Total booking hari ini', 'icon' => 'clipboard', 'tone' => 'brand'],
            ['label' => 'Servis Berjalan', 'value' => (string) $activeOrders, 'hint' => $activeOrders === 0 ? 'Tidak ada servis aktif' : 'Sedang diproses bengkel', 'icon' => 'wrench', 'tone' => 'neutral'],
            ['label' => 'Menunggu Check-in', 'value' => (string) $waitingCheckIn, 'hint' => $waitingCheckIn === 0 ? 'Belum ada check-in tertunda' : 'Booking siap check-in', 'icon' => 'clock', 'tone' => 'warm'],
            ['label' => 'Stok Rendah', 'value' => (string) $lowStock, 'hint' => $lowStock === 0 ? 'Semua stok aman' : 'Perlu restock segera', 'icon' => 'box', 'tone' => 'neutral'],
        ];
    }

    /**
     * @return list<array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    private function mechanicMetrics(User $user, CarbonImmutable $todayStart, CarbonImmutable $todayEnd): array
    {
        $assignedBase = ServiceOrder::query()
            ->whereHas('activeMechanicAssignments', fn (Builder $query) => $query->where('mechanic_id', $user->getKey()));

        $activeTasks = (clone $assignedBase)->active()->count();
        $waitingInspection = (clone $assignedBase)
            ->whereIn('status', [ServiceOrderStatus::WaitingQueue, ServiceOrderStatus::BeingInspected])
            ->count();
        $completedToday = ServiceOrder::query()
            ->whereHas('mechanicAssignments', fn (Builder $query) => $query->where('mechanic_id', $user->getKey()))
            ->whereIn('status', ServiceOrderStatus::lockedCases())
            ->whereBetween('completed_at', [$todayStart, $todayEnd])
            ->count();

        return [
            ['label' => 'Tugas Aktif', 'value' => (string) $activeTasks, 'hint' => $activeTasks === 0 ? 'Belum ada penugasan' : 'Work order aktif Anda', 'icon' => 'wrench', 'tone' => 'brand'],
            ['label' => 'Menunggu / Inspeksi', 'value' => (string) $waitingInspection, 'hint' => $waitingInspection === 0 ? 'Belum ada kendaraan' : 'Perlu dicek segera', 'icon' => 'clipboard', 'tone' => 'warm'],
            ['label' => 'Selesai Hari Ini', 'value' => (string) $completedToday, 'hint' => $completedToday === 0 ? 'Belum ada pekerjaan selesai' : 'Diselesaikan hari ini', 'icon' => 'check', 'tone' => 'neutral'],
        ];
    }

    /**
     * @return list<array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    private function inventoryMetrics(CarbonImmutable $todayStart, CarbonImmutable $todayEnd): array
    {
        $totalSpareparts = Sparepart::query()->active()->count();
        $lowStock = Sparepart::query()->active()->lowStock()->count();
        $todayMovements = InventoryMovement::query()->whereBetween('created_at', [$todayStart, $todayEnd])->count();

        return [
            ['label' => 'Total Sparepart', 'value' => (string) $totalSpareparts, 'hint' => $totalSpareparts === 0 ? 'Katalog masih kosong' : 'Item aktif di katalog', 'icon' => 'box', 'tone' => 'brand'],
            ['label' => 'Stok Rendah', 'value' => (string) $lowStock, 'hint' => $lowStock === 0 ? 'Semua stok aman' : 'Pada atau di bawah minimum', 'icon' => 'alert', 'tone' => 'warm'],
            ['label' => 'Pergerakan Hari Ini', 'value' => (string) $todayMovements, 'hint' => $todayMovements === 0 ? 'Belum ada transaksi stok' : 'Transaksi masuk/keluar/koreksi', 'icon' => 'history', 'tone' => 'neutral'],
        ];
    }

    /**
     * @return list<array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    private function cashierMetrics(CarbonImmutable $todayStart, CarbonImmutable $todayEnd): array
    {
        $openInvoices = Invoice::query()
            ->whereNotNull('issued_at')
            ->whereIn('payment_status', [InvoiceStatus::Unpaid, InvoiceStatus::PartiallyPaid])
            ->count();

        $todayPaymentsQuery = Payment::query()
            ->where('payment_status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$todayStart, $todayEnd]);

        $todayPaymentCount = (clone $todayPaymentsQuery)->count();
        $todayRevenue = (float) (clone $todayPaymentsQuery)->sum('amount');

        return [
            ['label' => 'Invoice Belum Lunas', 'value' => (string) $openInvoices, 'hint' => $openInvoices === 0 ? 'Tidak ada tagihan terbuka' : 'Menunggu pelunasan', 'icon' => 'cash', 'tone' => 'warm'],
            ['label' => 'Pembayaran Hari Ini', 'value' => (string) $todayPaymentCount, 'hint' => $todayPaymentCount === 0 ? 'Belum ada pembayaran' : 'Transaksi berhasil', 'icon' => 'clipboard', 'tone' => 'neutral'],
            ['label' => 'Pendapatan Hari Ini', 'value' => 'Rp '.number_format($todayRevenue, 0, ',', '.'), 'hint' => $todayRevenue <= 0 ? 'Belum ada transaksi' : 'Basis kas masuk hari ini', 'icon' => 'chart', 'tone' => 'brand'],
        ];
    }

    /**
     * @return list<array{label: string, value: string, hint: string, icon: string, tone: string}>
     */
    private function ownerMetrics(CarbonImmutable $todayStart, CarbonImmutable $todayEnd): array
    {
        $todayRevenue = (float) Payment::query()
            ->where('payment_status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$todayStart, $todayEnd])
            ->sum('amount');

        $todayServices = ServiceOrder::query()
            ->whereBetween('checked_in_at', [$todayStart, $todayEnd])
            ->count();

        $newCustomers = User::query()
            ->where('role', UserRole::Customer)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $lowStock = Sparepart::query()->active()->lowStock()->count();

        return [
            ['label' => 'Pendapatan Hari Ini', 'value' => 'Rp '.number_format($todayRevenue, 0, ',', '.'), 'hint' => $todayRevenue <= 0 ? 'Belum ada transaksi' : 'Pembayaran berhasil hari ini', 'icon' => 'chart', 'tone' => 'brand'],
            ['label' => 'Servis Hari Ini', 'value' => (string) $todayServices, 'hint' => $todayServices === 0 ? 'Belum ada servis' : 'Work order check-in hari ini', 'icon' => 'wrench', 'tone' => 'neutral'],
            ['label' => 'Pelanggan Baru', 'value' => (string) $newCustomers, 'hint' => $newCustomers === 0 ? 'Belum ada pelanggan baru' : 'Mendaftar hari ini', 'icon' => 'users', 'tone' => 'warm'],
            ['label' => 'Stok Rendah', 'value' => (string) $lowStock, 'hint' => $lowStock === 0 ? 'Semua stok aman' : 'Perlu restock', 'icon' => 'box', 'tone' => 'neutral'],
        ];
    }

    /**
     * @return list<array{title: string, subtitle: string, badge: string, badgeTone: string, url: string}>
     */
    private function activitiesFor(UserRole $role, User $user): array
    {
        return match ($role) {
            UserRole::Admin => ServiceOrder::query()
                ->with(['motorcycle', 'customer'])
                ->orderByDesc('checked_in_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (ServiceOrder $order): array => [
                    'title' => $order->work_order_number.' — '.($order->motorcycle?->displayName() ?? 'Motor'),
                    'subtitle' => ($order->customer?->name ?? 'Pelanggan').' · '.$order->checkedInAtLocal()?->translatedFormat('d M H:i'),
                    'badge' => $order->status->label(),
                    'badgeTone' => $order->status->tone(),
                    'url' => route('staff.service-orders.show', $order),
                ])
                ->all(),

            UserRole::Mechanic => ServiceOrder::query()
                ->whereHas('activeMechanicAssignments', fn (Builder $query) => $query->where('mechanic_id', $user->getKey()))
                ->active()
                ->with(['motorcycle', 'customer'])
                ->orderByDesc('checked_in_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (ServiceOrder $order): array => [
                    'title' => $order->work_order_number.' — '.($order->motorcycle?->displayName() ?? 'Motor'),
                    'subtitle' => ($order->motorcycle?->license_plate ?? '—').' · '.($order->customer?->name ?? 'Pelanggan'),
                    'badge' => $order->status->label(),
                    'badgeTone' => $order->status->tone(),
                    'url' => route('staff.service-orders.show', $order),
                ])
                ->all(),

            UserRole::InventoryStaff => InventoryMovement::query()
                ->with(['sparepart' => fn ($query) => $query->withTrashed()])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (InventoryMovement $movement): array => [
                    'title' => ($movement->sparepart?->name ?? 'Sparepart').' ('.$movement->formattedDelta().' '.($movement->sparepart?->unit ?? '').')',
                    'subtitle' => $movement->created_at?->timezone(config('app.display_timezone'))->translatedFormat('d M H:i').' · Saldo: '.number_format((float) $movement->quantity_after, 0, ',', '.'),
                    'badge' => $movement->movement_type->label(),
                    'badgeTone' => $movement->movement_type === InventoryMovementType::In ? 'bg-brand-soft text-brand-dark' : ($movement->movement_type === InventoryMovementType::Adjustment ? 'bg-warm text-[#8A5A00]' : 'bg-canvas text-ink/70'),
                    'url' => $movement->sparepart ? route('staff.spareparts.show', $movement->sparepart) : route('staff.stock-movements.index'),
                ])
                ->all(),

            UserRole::Cashier => Invoice::query()
                ->whereNotNull('issued_at')
                ->with('serviceOrder.customer')
                ->orderByDesc('issued_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (Invoice $invoice): array => [
                    'title' => $invoice->invoice_number.' — '.$invoice->formattedTotal(),
                    'subtitle' => ($invoice->serviceOrder?->customer?->name ?? 'Pelanggan').' · '.$invoice->issued_at?->timezone(config('app.display_timezone'))->translatedFormat('d M H:i'),
                    'badge' => $invoice->payment_status->label(),
                    'badgeTone' => $invoice->payment_status->tone(),
                    'url' => route('staff.invoices.show', $invoice),
                ])
                ->all(),

            UserRole::Owner => Payment::query()
                ->where('payment_status', PaymentStatus::Paid)
                ->with('invoice.serviceOrder.customer')
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(fn (Payment $payment): array => [
                    'title' => ($payment->invoice?->invoice_number ?? 'Invoice').' — '.$payment->formattedAmount(),
                    'subtitle' => ($payment->invoice?->serviceOrder?->customer?->name ?? 'Pelanggan').' · '.$payment->methodLabel().' · '.$payment->formattedPaidAt(),
                    'badge' => $payment->payment_status->label(),
                    'badgeTone' => 'bg-brand-soft text-brand-dark',
                    'url' => $payment->invoice ? route('staff.invoices.show', $payment->invoice) : route('staff.reports.index'),
                ])
                ->all(),

            default => [],
        };
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private function quickActionsFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::Admin => [
                ['label' => 'Check-in booking', 'url' => route('staff.bookings.index')],
                ['label' => 'Buat servis walk-in', 'url' => route('staff.service-orders.create')],
                ['label' => 'Kelola work order & mekanik', 'url' => route('staff.service-orders.index')],
            ],
            UserRole::Mechanic => [
                ['label' => 'Lihat tugas aktif', 'url' => route('staff.service-orders.index')],
                ['label' => 'Lihat riwayat pengerjaan', 'url' => route('staff.mechanic-history')],
                ['label' => 'Cek katalog sparepart', 'url' => route('staff.spareparts.index')],
            ],
            UserRole::InventoryStaff => [
                ['label' => 'Tambah stok masuk', 'url' => route('staff.stock-in.create')],
                ['label' => 'Lihat pergerakan stok', 'url' => route('staff.stock-movements.index')],
                ['label' => 'Lihat stok rendah', 'url' => route('staff.spareparts.index', ['low_stock' => 1])],
            ],
            UserRole::Cashier => [
                ['label' => 'Buka daftar invoice', 'url' => route('staff.invoices.index')],
                ['label' => 'Lihat antrean hari ini', 'url' => route('staff.bookings.index')],
                ['label' => 'Lihat work order selesai', 'url' => route('staff.service-orders.index')],
            ],
            UserRole::Owner => [
                ['label' => 'Lihat laporan pendapatan & servis', 'url' => route('staff.reports.index')],
                ['label' => 'Lihat data pelanggan', 'url' => route('staff.customers.index')],
                ['label' => 'Lihat stok rendah', 'url' => route('staff.spareparts.index', ['low_stock' => 1])],
            ],
            default => [],
        };
    }
}
