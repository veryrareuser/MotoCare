@php
    $canRecord = auth()->user()->can('create', App\Models\Sparepart::class);
@endphp

<x-app-layout title="Pergerakan Stok">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-dark">Inventaris</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink">Pergerakan Stok</h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-muted">
                    Catatan lengkap seluruh transaksi stok masuk, stok keluar dari work order, dan penyesuaian stok.
                </p>
            </div>

            @if ($canRecord)
                <a
                    href="{{ route('staff.stock-in.create') }}"
                    class="inline-flex items-center gap-2 rounded-[10px] bg-brand px-4 py-2.5 text-sm font-bold text-ink shadow-sm transition hover:bg-brand-accent"
                >
                    <x-icon name="plus" class="h-4 w-4" />
                    Catat Stok Masuk
                </a>
            @endif
        </div>

        <section class="grid gap-4 sm:grid-cols-3">
            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand-dark">
                    <x-icon name="plus" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Stok Masuk Hari Ini</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ $todayInCount }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Transaksi penerimaan barang</p>
                </div>
            </article>

            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-canvas text-ink/70">
                    <x-icon name="wrench" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Stok Keluar Hari Ini</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ $todayOutCount }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Pemakaian pada work order</p>
                </div>
            </article>

            <article class="flex items-start gap-4 rounded-2xl border border-line bg-white p-5 shadow-card">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-warm text-[#8A5A00]">
                    <x-icon name="alert" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">Sparepart Menipis</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-ink">{{ $lowStockCount }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">
                        <a href="{{ route('staff.spareparts.index', ['low_stock' => 1]) }}" class="font-semibold text-[#8A5A00] hover:underline">
                            Lihat daftar
                        </a>
                    </p>
                </div>
            </article>
        </section>

        <form method="GET" action="{{ route('staff.stock-movements.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[220px] flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                <x-text-input
                    name="search"
                    type="search"
                    class="block w-full pl-10"
                    :value="$search"
                    placeholder="Cari sparepart, SKU, atau catatan"
                />
            </div>

            <x-select-input name="movement_type" class="w-auto min-w-[160px]">
                <option value="">Semua jenis</option>
                @foreach (App\Enums\InventoryMovementType::cases() as $type)
                    <option value="{{ $type->value }}" @selected($movementType === $type)>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </x-select-input>

            <x-text-input
                name="date"
                type="date"
                class="w-auto"
                :value="$date"
            />

            <x-secondary-button type="submit">Terapkan</x-secondary-button>

            @if ($search !== '' || $movementType !== null || $date !== '')
                <a href="{{ route('staff.stock-movements.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                    Reset
                </a>
            @endif
        </form>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-4 font-bold">Waktu</th>
                            <th class="px-6 py-4 font-bold">Sparepart</th>
                            <th class="px-6 py-4 font-bold">Jenis</th>
                            <th class="px-6 py-4 font-bold">Perubahan</th>
                            <th class="px-6 py-4 font-bold">Saldo Akhir</th>
                            <th class="px-6 py-4 font-bold">Dicatat oleh</th>
                            <th class="px-6 py-4 font-bold">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($movements as $movement)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-muted">
                                    {{ $movement->created_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i') }}
                                </td>

                                <td class="px-6 py-4">
                                    @if ($movement->sparepart)
                                        <a href="{{ route('staff.spareparts.show', $movement->sparepart) }}" class="block group">
                                            <p class="text-sm font-semibold text-ink group-hover:text-brand-dark">{{ $movement->sparepart->name }}</p>
                                            <p class="mt-0.5 font-mono text-[11px] uppercase tracking-wide text-muted">{{ $movement->sparepart->sku }}</p>
                                        </a>
                                    @else
                                        <span class="text-sm text-muted">Sparepart terhapus</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4">
                                    @php
                                        $tone = match ($movement->movement_type) {
                                            App\Enums\InventoryMovementType::In => 'bg-brand-soft text-brand-dark',
                                            App\Enums\InventoryMovementType::Out => 'bg-canvas text-ink/70',
                                            App\Enums\InventoryMovementType::Adjustment => 'bg-warm text-[#8A5A00]',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $tone }}">
                                        {{ $movement->movement_type->label() }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold {{ $movement->isIncrease() ? 'text-brand-dark' : 'text-red-600' }}">
                                    {{ $movement->formattedDelta() }} {{ $movement->sparepart?->unit ?? '' }}
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-sm text-ink">
                                    {{ number_format((float) $movement->quantity_after, 0, ',', '.') }} {{ $movement->sparepart?->unit ?? '' }}
                                </td>

                                <td class="px-6 py-4 text-sm text-ink/80">
                                    {{ $movement->performedBy?->name ?? 'Sistem' }}
                                </td>

                                <td class="px-6 py-4 text-xs text-muted">
                                    {{ $movement->notes ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-soft text-brand-dark">
                                            <x-icon name="history" class="h-6 w-6" />
                                        </div>
                                        <p class="mt-4 text-sm font-semibold text-ink">Belum ada pergerakan stok</p>
                                        <p class="mt-1 text-sm text-muted">
                                            Transaksi stok masuk, pemakaian work order, dan penyesuaian akan tercatat di sini.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($movements->hasPages())
                <div class="border-t border-line px-6 py-4">
                    {{ $movements->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
