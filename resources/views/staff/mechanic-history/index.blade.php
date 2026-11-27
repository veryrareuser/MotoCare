<x-app-layout title="Riwayat Pengerjaan">
    <div class="space-y-6">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-dark">Mekanik</p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink">Riwayat Pengerjaan</h2>
            <p class="mt-1 max-w-xl text-sm leading-relaxed text-muted">
                Daftar work order selesai dan sudah diambil pelanggan yang pernah Anda kerjakan.
            </p>
        </div>

        <section class="grid gap-4 sm:grid-cols-3">
            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand-dark">
                    <x-icon name="check" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Total Selesai</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ $totalCompleted }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Sepanjang waktu</p>
                </div>
            </article>

            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-canvas text-ink/70">
                    <x-icon name="calendar" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Bulan Ini</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ $completedThisMonth }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Work order selesai</p>
                </div>
            </article>

            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-warm text-[#8A5A00]">
                    <x-icon name="wrench" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Hari Ini</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ $completedToday }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Diselesaikan hari ini</p>
                </div>
            </article>
        </section>

        <form method="GET" action="{{ route('staff.mechanic-history') }}" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[240px] flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                <x-text-input
                    name="search"
                    type="search"
                    class="block w-full pl-10"
                    :value="$search"
                    placeholder="Cari nomor WO, pelanggan, atau plat nomor"
                />
            </div>

            <x-text-input
                name="date"
                type="date"
                class="w-auto"
                :value="$date"
            />

            <x-secondary-button type="submit">Terapkan</x-secondary-button>

            @if ($search !== '' || $date !== '')
                <a href="{{ route('staff.mechanic-history') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                    Reset
                </a>
            @endif
        </form>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-4 font-bold">Work Order</th>
                            <th class="px-6 py-4 font-bold">Pelanggan &amp; Motor</th>
                            <th class="px-6 py-4 font-bold">Rincian</th>
                            <th class="px-6 py-4 font-bold">Selesai</th>
                            <th class="px-6 py-4 font-bold">Status</th>
                            <th class="px-6 py-4 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($serviceOrders as $order)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="px-6 py-4">
                                    <p class="font-mono text-xs font-bold text-ink">{{ $order->work_order_number }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">Odometer: {{ number_format($order->odometer_in, 0, ',', '.') }} km</p>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="text-sm font-semibold text-ink">{{ $order->motorcycle?->displayName() ?? 'Motor terhapus' }}</p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        {{ $order->motorcycle?->license_plate ?? '—' }} &middot; {{ $order->customer?->name ?? 'Pelanggan' }}
                                    </p>
                                </td>

                                <td class="px-6 py-4 text-xs text-muted">
                                    {{ $order->services_count }} layanan &middot; {{ $order->parts_count }} sparepart
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-xs text-muted">
                                    {{ $order->completed_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i') ?? '—' }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $order->status->tone() }}">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <a
                                        href="{{ route('staff.service-orders.show', $order) }}"
                                        class="inline-flex items-center gap-2 rounded-[10px] border border-line bg-white px-3.5 py-2 text-xs font-semibold text-ink transition hover:bg-canvas"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-soft text-brand-dark">
                                            <x-icon name="history" class="h-6 w-6" />
                                        </div>
                                        <p class="mt-4 text-sm font-semibold text-ink">Belum ada riwayat pengerjaan</p>
                                        <p class="mt-1 text-sm text-muted">
                                            Work order yang sudah selesai Anda kerjakan akan tampil di sini.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($serviceOrders->hasPages())
                <div class="border-t border-line px-6 py-4">
                    {{ $serviceOrders->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
