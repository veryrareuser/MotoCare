<x-app-layout title="Laporan">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-dark">Owner</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink">Laporan Operasional &amp; Keuangan</h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-muted">
                    Ringkasan pendapatan kas (basis pembayaran berhasil), nilai invoice, volume servis, pemakaian sparepart, dan stok menipis.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('staff.reports.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-5 shadow-card">
            <div>
                <x-input-label for="from" value="Dari tanggal" />
                <x-text-input
                    id="from"
                    name="from"
                    type="date"
                    class="mt-1.5 block"
                    :value="$fromDate->toDateString()"
                />
            </div>

            <div>
                <x-input-label for="to" value="Sampai tanggal" />
                <x-text-input
                    id="to"
                    name="to"
                    type="date"
                    class="mt-1.5 block"
                    :value="$toDate->toDateString()"
                />
            </div>

            <x-primary-button>Terapkan Periode</x-primary-button>

            <a href="{{ route('staff.reports.index') }}" class="pb-2.5 text-sm font-semibold text-muted transition hover:text-ink">
                Bulan ini
            </a>
        </form>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand-dark">
                    <x-icon name="cash" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Pendapatan Kas</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">Rp {{ number_format($cashRevenue, 0, ',', '.') }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">{{ $paymentCount }} pembayaran berhasil</p>
                </div>
            </article>

            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-canvas text-ink/70">
                    <x-icon name="clipboard" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Total Di-invoice</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">Rp {{ number_format($invoicedTotal, 0, ',', '.') }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">{{ $invoicedCount }} invoice final</p>
                </div>
            </article>

            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-warm text-[#8A5A00]">
                    <x-icon name="clock" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Piutang Terbuka</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">Rp {{ number_format($outstandingReceivables, 0, ',', '.') }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Invoice final belum lunas</p>
                </div>
            </article>

            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand-dark">
                    <x-icon name="wrench" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Volume Servis</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ $serviceVolume }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">{{ $completedServiceVolume }} selesai / diambil</p>
                </div>
            </article>
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <article class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h3 class="text-base font-semibold tracking-tight text-ink">Pendapatan per Metode Pembayaran</h3>
                <p class="mt-0.5 text-xs text-muted">Periode {{ $fromDate->translatedFormat('d M Y') }} &ndash; {{ $toDate->translatedFormat('d M Y') }}</p>

                <div class="mt-5 space-y-3">
                    @foreach (App\Enums\PaymentMethod::cases() as $method)
                        @php
                            $row = $revenueByMethod->get($method->value, ['label' => $method->label(), 'count' => 0, 'amount' => 0]);
                        @endphp
                        <div class="flex items-center justify-between rounded-xl border border-line bg-canvas/40 px-4 py-3">
                            <div>
                                <p class="text-sm font-semibold text-ink">{{ $row['label'] }}</p>
                                <p class="text-xs text-muted">{{ $row['count'] }} transaksi</p>
                            </div>
                            <p class="text-sm font-bold text-ink">Rp {{ number_format($row['amount'], 0, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="rounded-2xl border border-line bg-white p-6 shadow-card">
                <h3 class="text-base font-semibold tracking-tight text-ink">Distribusi Status Work Order</h3>
                <p class="mt-0.5 text-xs text-muted">Work order yang check-in pada periode terpilih.</p>

                <div class="mt-5 space-y-3">
                    @foreach (App\Enums\ServiceOrderStatus::cases() as $statusCase)
                        @php
                            $count = (int) ($serviceStatusCounts[$statusCase->value] ?? 0);
                        @endphp
                        <div class="flex items-center justify-between rounded-xl border border-line bg-canvas/40 px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $statusCase->tone() }}">
                                {{ $statusCase->label() }}
                            </span>
                            <p class="text-sm font-bold text-ink">{{ $count }} work order</p>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="border-b border-line px-6 py-4">
                <h3 class="text-base font-semibold tracking-tight text-ink">Pemakaian Sparepart Terbanyak</h3>
                <p class="mt-0.5 text-xs text-muted">10 sparepart paling banyak dipakai pada work order periode terpilih.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-3 font-bold">Sparepart</th>
                            <th class="px-6 py-3 font-bold">Jumlah Terpakai</th>
                            <th class="px-6 py-3 text-right font-bold">Nilai Penjualan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($sparepartUsage as $usage)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="px-6 py-3.5">
                                    <p class="text-sm font-semibold text-ink">{{ $usage->sparepart?->name ?? 'Sparepart terhapus' }}</p>
                                    <p class="mt-0.5 font-mono text-[11px] uppercase tracking-wide text-muted">{{ $usage->sparepart?->sku ?? '—' }}</p>
                                </td>
                                <td class="px-6 py-3.5 text-sm font-semibold text-ink">
                                    {{ number_format((float) $usage->total_qty, 0, ',', '.') }} {{ $usage->sparepart?->unit ?? '' }}
                                </td>
                                <td class="px-6 py-3.5 text-right text-sm font-semibold text-ink">
                                    Rp {{ number_format((float) $usage->total_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-sm text-muted">
                                    Belum ada pemakaian sparepart pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="flex items-center justify-between border-b border-line px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold tracking-tight text-ink">Daftar Stok Menipis</h3>
                    <p class="mt-0.5 text-xs text-muted">Sparepart aktif dengan saldo pada atau di bawah stok minimum.</p>
                </div>
                <a href="{{ route('staff.spareparts.index', ['low_stock' => 1]) }}" class="text-xs font-semibold text-brand-dark hover:underline">
                    Buka katalog &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-3 font-bold">Sparepart</th>
                            <th class="px-6 py-3 font-bold">Saldo Saat Ini</th>
                            <th class="px-6 py-3 font-bold">Stok Minimum</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($lowStockSpareparts as $sparepart)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="px-6 py-3.5">
                                    <a href="{{ route('staff.spareparts.show', $sparepart) }}" class="text-sm font-semibold text-ink hover:text-brand-dark">
                                        {{ $sparepart->name }}
                                    </a>
                                    <p class="mt-0.5 font-mono text-[11px] uppercase tracking-wide text-muted">{{ $sparepart->sku }}</p>
                                </td>
                                <td class="px-6 py-3.5 text-sm font-semibold text-[#8A5A00]">
                                    {{ $sparepart->formattedStock() }}
                                </td>
                                <td class="px-6 py-3.5 text-sm text-muted">
                                    {{ number_format($sparepart->minimum_stock, 0, ',', '.') }} {{ $sparepart->unit }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-sm text-muted">
                                    Semua stok sparepart dalam kondisi aman.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
