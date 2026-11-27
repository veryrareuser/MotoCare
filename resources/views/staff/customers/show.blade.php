@php
    $isAdmin = auth()->user()->role === App\Enums\UserRole::Admin;
@endphp

<x-app-layout :title="$customer->name">
    <div class="mx-auto max-w-5xl space-y-6">
        <a
            href="{{ route('staff.customers.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-muted transition hover:text-ink"
        >
            <x-icon name="arrow-left" class="h-4 w-4" />
            Kembali ke daftar pelanggan
        </a>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand-soft text-base font-bold text-brand-dark">
                    {{ $customer->initials() }}
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-dark">Detail Pelanggan</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-ink">{{ $customer->name }}</h2>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-muted">
                        <span>{{ $customer->email }}</span>
                        <span>&middot;</span>
                        <span>{{ $customer->phone ?? 'Tanpa nomor HP' }}</span>
                        @if ($customer->is_active)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-dark">
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-muted">
                                Nonaktif
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            @if ($isAdmin)
                <div>
                    @if ($customer->is_active)
                        <form method="POST" action="{{ route('staff.customers.deactivate', $customer) }}">
                            @csrf
                            @method('patch')
                            <x-secondary-button type="submit">Nonaktifkan Akun</x-secondary-button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('staff.customers.activate', $customer) }}">
                            @csrf
                            @method('patch')
                            <x-primary-button>Aktifkan Akun</x-primary-button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <section class="rounded-2xl border border-line bg-white p-6 shadow-card">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold tracking-tight text-ink">Motor Terdaftar</h3>
                    <p class="mt-0.5 text-xs text-muted">{{ $customer->motorcycles->count() }} dari {{ App\Models\Motorcycle::MAX_PER_CUSTOMER }} slot terpakai.</p>
                </div>
            </div>

            @if ($customer->motorcycles->isNotEmpty())
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($customer->motorcycles as $motorcycle)
                        <div class="flex items-start gap-3 rounded-xl border border-line bg-canvas/40 p-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand-dark">
                                <x-icon name="motorcycle" class="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">{{ $motorcycle->displayName() }}</p>
                                <p class="mt-0.5 font-mono text-xs font-semibold text-brand-dark">{{ $motorcycle->license_plate }}</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $motorcycle->year ? 'Tahun '.$motorcycle->year : 'Tahun tidak dicatat' }}
                                    @if ($motorcycle->last_odometer)
                                        &middot; {{ number_format($motorcycle->last_odometer, 0, ',', '.') }} km
                                    @endif
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-sm text-muted">Pelanggan belum mendaftarkan motor.</p>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="border-b border-line px-6 py-4">
                <h3 class="text-base font-semibold tracking-tight text-ink">Riwayat Work Order Terbaru</h3>
                <p class="mt-0.5 text-xs text-muted">Maksimal 10 transaksi servis terakhir.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-3 font-bold">Work Order</th>
                            <th class="px-6 py-3 font-bold">Motor</th>
                            <th class="px-6 py-3 font-bold">Status</th>
                            <th class="px-6 py-3 font-bold">Total</th>
                            <th class="px-6 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentServiceOrders as $order)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="px-6 py-3.5">
                                    <p class="font-mono text-xs font-bold text-ink">{{ $order->work_order_number }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">{{ $order->checkedInAtLocal()?->translatedFormat('d M Y H:i') }}</p>
                                </td>
                                <td class="px-6 py-3.5 text-sm text-ink">
                                    {{ $order->motorcycle?->displayName() ?? 'Motor terhapus' }}
                                    <span class="block text-xs text-muted">{{ $order->motorcycle?->license_plate ?? '—' }}</span>
                                </td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $order->status->tone() }}">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-sm font-semibold text-ink">
                                    {{ $order->formattedTotalAmount() }}
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <a href="{{ route('staff.service-orders.show', $order) }}" class="text-xs font-semibold text-brand-dark hover:underline">
                                        Buka WO
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-muted">
                                    Belum ada riwayat work order untuk pelanggan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="border-b border-line px-6 py-4">
                <h3 class="text-base font-semibold tracking-tight text-ink">Riwayat Booking Terbaru</h3>
                <p class="mt-0.5 text-xs text-muted">Maksimal 10 booking terakhir.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-3 font-bold">Antrean</th>
                            <th class="px-6 py-3 font-bold">Jadwal</th>
                            <th class="px-6 py-3 font-bold">Motor</th>
                            <th class="px-6 py-3 font-bold">Status</th>
                            <th class="px-6 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentBookings as $booking)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="px-6 py-3.5 font-mono text-xs font-bold text-ink">
                                    {{ $booking->queue_number }}
                                </td>
                                <td class="px-6 py-3.5 text-xs text-muted">
                                    {{ $booking->scheduledAtLocal()?->translatedFormat('d M Y H:i') }}
                                </td>
                                <td class="px-6 py-3.5 text-sm text-ink">
                                    {{ $booking->motorcycle?->displayName() ?? 'Motor terhapus' }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $booking->status->tone() }}">
                                        {{ $booking->status->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <a href="{{ route('staff.bookings.show', $booking) }}" class="text-xs font-semibold text-brand-dark hover:underline">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-muted">
                                    Belum ada riwayat booking untuk pelanggan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
