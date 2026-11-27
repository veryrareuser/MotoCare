@php
    $currentType = old('movement_type', App\Enums\InventoryMovementType::In->value);
    $currentSparepartId = old('sparepart_id', $selectedSparepartId);
@endphp

<x-app-layout title="Stok Masuk">
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-dark">Inventaris</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink">Stok Masuk &amp; Penyesuaian</h2>
                <p class="mt-1 max-w-xl text-sm leading-relaxed text-muted">
                    Catat penerimaan barang dari supplier atau sesuaikan saldo stok sparepart secara langsung.
                </p>
            </div>

            <a
                href="{{ route('staff.stock-movements.index') }}"
                class="inline-flex items-center gap-2 rounded-[10px] border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-canvas"
            >
                <x-icon name="history" class="h-4 w-4" />
                Lihat Riwayat Lengkap
            </a>
        </div>

        <section class="rounded-2xl border border-line bg-white p-6 shadow-card sm:p-8">
            <h3 class="text-base font-semibold tracking-tight text-ink">Formulir Pergerakan Stok</h3>
            <p class="mt-1 text-sm leading-relaxed text-muted">
                Pilih sparepart dan masukkan jumlah stok yang masuk atau disesuaikan. Saldo akan diperbarui otomatis.
            </p>

            <form
                method="POST"
                action="{{ route('staff.stock-in.store') }}"
                class="mt-6 space-y-5"
                x-data="{ type: '{{ $currentType }}' }"
            >
                @csrf

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-input-label for="sparepart_id" value="Sparepart" />
                        <x-select-input id="sparepart_id" name="sparepart_id" class="mt-2 block w-full" required>
                            <option value="">Pilih sparepart...</option>
                            @foreach ($spareparts as $sparepart)
                                <option value="{{ $sparepart->getKey() }}" @selected((string) $currentSparepartId === (string) $sparepart->getKey())>
                                    {{ $sparepart->name }} ({{ $sparepart->sku }}) — Stok: {{ $sparepart->formattedStock() }}
                                </option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('sparepart_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="movement_type" value="Jenis pergerakan" />
                        <x-select-input id="movement_type" name="movement_type" class="mt-2 block w-full" x-model="type" required>
                            @foreach (App\Enums\InventoryMovementType::manualCases() as $type)
                                <option value="{{ $type->value }}" @selected($currentType === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('movement_type')" class="mt-2" />
                    </div>

                    <div x-show="type === 'adjustment'" x-cloak>
                        <x-input-label for="direction" value="Arah penyesuaian" />
                        <x-select-input id="direction" name="direction" class="mt-2 block w-full">
                            <option value="increase" @selected(old('direction') === 'increase')>Menambah stok</option>
                            <option value="decrease" @selected(old('direction') === 'decrease')>Mengurangi stok</option>
                        </x-select-input>
                        <x-input-error :messages="$errors->get('direction')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="quantity" value="Jumlah" />
                        <x-text-input
                            id="quantity"
                            name="quantity"
                            type="number"
                            min="1"
                            step="1"
                            class="mt-2 block w-full"
                            :value="old('quantity')"
                            placeholder="10"
                            required
                            autocomplete="off"
                        />
                        <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="notes" value="Catatan (opsional)" />
                        <x-text-input
                            id="notes"
                            name="notes"
                            type="text"
                            class="mt-2 block w-full"
                            :value="old('notes')"
                            placeholder="Contoh: Kiriman supplier / stok opname"
                            autocomplete="off"
                        />
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>
                </div>

                <div class="flex items-center gap-3 border-t border-line pt-5">
                    <x-primary-button>Simpan Stok</x-primary-button>
                    <p class="text-xs text-muted">Setiap perubahan stok dicatat ke buku besar pergerakan stok.</p>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="flex items-center justify-between border-b border-line px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold tracking-tight text-ink">Input Manual Terakhir</h3>
                    <p class="mt-0.5 text-xs text-muted">10 pencatatan stok masuk dan penyesuaian terbaru.</p>
                </div>
                <a href="{{ route('staff.stock-movements.index') }}" class="text-xs font-semibold text-brand-dark hover:underline">
                    Semua pergerakan &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-line bg-canvas/60">
                        <tr class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th class="px-6 py-3 font-bold">Waktu</th>
                            <th class="px-6 py-3 font-bold">Sparepart</th>
                            <th class="px-6 py-3 font-bold">Jenis</th>
                            <th class="px-6 py-3 font-bold">Perubahan</th>
                            <th class="px-6 py-3 font-bold">Saldo</th>
                            <th class="px-6 py-3 font-bold">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentMovements as $movement)
                            <tr class="transition hover:bg-canvas/40">
                                <td class="whitespace-nowrap px-6 py-3.5 text-xs text-muted">
                                    {{ $movement->created_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i') }}
                                </td>
                                <td class="px-6 py-3.5 text-sm font-semibold text-ink">
                                    {{ $movement->sparepart?->name ?? 'Sparepart terhapus' }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $movement->movement_type === App\Enums\InventoryMovementType::In ? 'bg-brand-soft text-brand-dark' : 'bg-warm text-[#8A5A00]' }}">
                                        {{ $movement->movement_type->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-sm font-semibold {{ $movement->isIncrease() ? 'text-brand-dark' : 'text-red-600' }}">
                                    {{ $movement->formattedDelta() }} {{ $movement->sparepart?->unit ?? '' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-sm text-ink">
                                    {{ number_format((float) $movement->quantity_after, 0, ',', '.') }} {{ $movement->sparepart?->unit ?? '' }}
                                </td>
                                <td class="px-6 py-3.5 text-xs text-muted">
                                    {{ $movement->notes ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-sm text-muted">
                                    Belum ada pencatatan stok manual.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
