<x-app-layout title="Pelanggan">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-dark">Data Master</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink">Pelanggan</h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-muted">
                    Daftar pelanggan terdaftar beserta jumlah motor, booking, dan riwayat servis di bengkel.
                </p>
            </div>

            <div class="flex items-center gap-3 text-xs font-semibold text-muted">
                <span class="rounded-full border border-line bg-white px-3.5 py-2">
                    Total: <strong class="text-ink">{{ $totalCustomers }}</strong>
                </span>
                <span class="rounded-full border border-line bg-white px-3.5 py-2">
                    Aktif: <strong class="text-brand-dark">{{ $activeCustomers }}</strong>
                </span>
            </div>
        </div>

        <form method="GET" action="{{ route('staff.customers.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[240px] flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                <x-text-input
                    name="search"
                    type="search"
                    class="block w-full pl-10"
                    :value="$search"
                    placeholder="Cari nama, email, telepon, atau plat nomor"
                />
            </div>

            <x-select-input name="status" class="w-auto min-w-[150px]">
                <option value="">Semua status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </x-select-input>

            <x-secondary-button type="submit">Terapkan</x-secondary-button>

            @if ($search !== '' || $status !== '')
                <a href="{{ route('staff.customers.index') }}" class="text-sm font-semibold text-muted transition hover:text-ink">
                    Reset
                </a>
            @endif
        </form>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-4 font-bold">Pelanggan</th>
                            <th class="px-6 py-4 font-bold">Kontak</th>
                            <th class="px-6 py-4 font-bold">Motor</th>
                            <th class="px-6 py-4 font-bold">Booking / Servis</th>
                            <th class="px-6 py-4 font-bold">Status</th>
                            <th class="px-6 py-4 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($customers as $customer)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-soft text-xs font-bold text-brand-dark">
                                            {{ $customer->initials() }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-ink">{{ $customer->name }}</p>
                                            <p class="mt-0.5 text-xs text-muted">Bergabung {{ $customer->created_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y') }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="text-sm text-ink">{{ $customer->email }}</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $customer->phone ?? 'Tanpa nomor HP' }}</p>
                                </td>

                                <td class="px-6 py-4 text-sm font-semibold text-ink">
                                    {{ $customer->motorcycles_count }} unit
                                </td>

                                <td class="px-6 py-4 text-xs text-muted">
                                    <span class="font-semibold text-ink">{{ $customer->bookings_count }}</span> booking
                                    &middot;
                                    <span class="font-semibold text-ink">{{ $customer->service_orders_count }}</span> servis
                                </td>

                                <td class="px-6 py-4">
                                    @if ($customer->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-brand-dark">
                                            <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-muted">
                                            <span class="h-1.5 w-1.5 rounded-full bg-muted"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <a
                                        href="{{ route('staff.customers.show', $customer) }}"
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
                                            <x-icon name="users" class="h-6 w-6" />
                                        </div>
                                        <p class="mt-4 text-sm font-semibold text-ink">
                                            {{ $search !== '' || $status !== '' ? 'Tidak ada pelanggan yang cocok' : 'Belum ada pelanggan terdaftar' }}
                                        </p>
                                        <p class="mt-1 text-sm text-muted">
                                            {{ $search !== '' || $status !== '' ? 'Coba kata kunci atau filter status lain.' : 'Pelanggan yang mendaftar akan tampil di sini.' }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <div class="border-t border-line px-6 py-4">
                    {{ $customers->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
