<div x-on:advertisement-delete-confirmed.window="$wire.deleteAdvertisement($event.detail.id)">
    <x-ui.page-heading title="Iklan" description="Kelola periode dan biaya iklan Arifa Collection.">
        <x-ui.button type="button" x-on:click="$wire.openCreateModal()">
            <x-ui.icon name="plus" class="h-4 w-4" />
            Tambah Iklan
        </x-ui.button>
    </x-ui.page-heading>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total Biaya Iklan</p>
            <p class="mt-1 text-lg font-semibold text-slate-900"><x-ui.money-display :amount="$summary['total_advertising_cost']" /></p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total Order</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['total_orders'], 0, ',', '.') }}</p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total Penjualan</p>
            <p class="mt-1 text-lg font-semibold text-slate-900"><x-ui.money-display :amount="$summary['total_sales_amount']" /></p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Estimasi Keuntungan</p>
            <p class="mt-1 text-lg font-semibold {{ $summary['profit_sign'] > 0 ? 'text-emerald-700' : ($summary['profit_sign'] < 0 ? 'text-red-700' : 'text-slate-500') }}"><x-ui.money-display :amount="$summary['estimated_profit']" /></p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Estimasi Keuntungan Setelah Iklan</p>
            <p class="mt-1 text-lg font-semibold {{ $summary['profit_after_advertising_sign'] > 0 ? 'text-emerald-700' : ($summary['profit_after_advertising_sign'] < 0 ? 'text-red-700' : 'text-slate-500') }}"><x-ui.money-display :amount="$summary['estimated_profit_after_advertising']" /></p>
        </x-ui.card>
    </div>

    <x-ui.card class="overflow-hidden">
        <div class="border-b border-stone-200 p-4">
            @php
                $salesStatusOptions = collect($salesStatuses)
                    ->map(fn ($status): array => ['value' => $status->value, 'label' => $status->label()])
                    ->prepend(['value' => '', 'label' => 'Semua Pesanan (Non-Cancel)'])
                    ->values()
                    ->all();
            @endphp
            <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[1.15fr_1fr_1fr_1fr_1.25fr_auto]">
                <x-ui.input id="search-advertisement" label="Nama Iklan" wire:model.live.debounce.300ms="searchName" placeholder="Cari nama iklan" aria-label="Cari nama iklan" class="h-10" />
                <x-ui.input id="filter-advertisement-start-date" label="Dari Tanggal" type="date" wire:model.live="filterStartDate" aria-label="Filter dari tanggal" class="h-10" />
                <x-ui.input id="filter-advertisement-end-date" label="Sampai Tanggal" type="date" wire:model.live="filterEndDate" error="filterEndDate" aria-label="Filter sampai tanggal" class="h-10" />
                <div>
                    <x-ui.label for="advertisement-status-filter">Status Iklan</x-ui.label>
                    <x-ui.filter-select
                        id="advertisement-status-filter"
                        wire-model="statusFilter"
                        :options="[
                            ['value' => '', 'label' => 'Semua Status'],
                            ['value' => 'running', 'label' => 'Berjalan'],
                            ['value' => 'finished', 'label' => 'Selesai'],
                        ]"
                    />
                </div>
                <div>
                    <x-ui.label for="sales-status-filter">Status Penjualan</x-ui.label>
                    <x-ui.filter-select id="sales-status-filter" wire-model="salesStatusFilter" :options="$salesStatusOptions" />
                </div>
                <x-ui.button type="button" variant="secondary" class="h-10 px-3.5" wire:click="resetFilters">
                    <x-ui.icon name="rotate-ccw" class="h-4 w-4" />
                    Reset
                </x-ui.button>
            </div>
            <p class="mt-3 text-xs text-slate-500">Performa berdasarkan seluruh penjualan selama periode iklan sesuai filter status.</p>
            <div class="mt-3 flex items-center justify-between gap-3">
                <p class="text-xs text-slate-500">{{ $advertisements->total() }} data ditemukan</p>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span>Per halaman</span>
                    <x-ui.select compact wire:model.live="perPage" aria-label="Jumlah data per halaman">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </x-ui.select>
                </div>
            </div>
        </div>

        @if ($advertisements->isEmpty())
            <x-ui.empty-state title="Belum ada iklan" description="Tambahkan iklan baru untuk mulai mencatat periode dan biaya iklan." />
        @else
            <x-ui.table>
                <thead class="bg-stone-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3 text-center">No</th>
                        <th class="min-w-44 px-4 py-3">Nama Iklan</th>
                        <th class="whitespace-nowrap px-4 py-3">Tanggal Mulai</th>
                        <th class="whitespace-nowrap px-4 py-3">Tanggal Selesai</th>
                        <th class="whitespace-nowrap px-4 py-3 text-center">Durasi</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Biaya Iklan</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Total Order</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Jumlah Barang</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Total Penjualan</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Estimasi Keuntungan</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Keuntungan Setelah Iklan</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Biaya per Order</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Rasio Penjualan/Iklan</th>
                        <th class="whitespace-nowrap px-4 py-3">Status</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @foreach ($advertisements as $advertisement)
                        @php
                            $performance = $performances->get($advertisement->id);
                            $deleteAdvertisementMessage = json_encode(
                                $advertisement->displayName().' akan dihapus permanen.',
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
                            );
                            $deleteAdvertisementAction = '$dispatch(\'confirm\', { title: \'Hapus iklan?\', message: '.$deleteAdvertisementMessage.', action: () => window.dispatchEvent(new CustomEvent(\'advertisement-delete-confirmed\', { detail: { id: '.$advertisement->id.' } })) })';
                        @endphp
                        <tr wire:key="advertisement-{{ $advertisement->id }}" class="align-middle hover:bg-stone-50/70">
                            <td class="px-4 py-3 text-center text-slate-500">{{ ($advertisements->currentPage() - 1) * $advertisements->perPage() + $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $advertisement->displayName() }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $advertisement->start_date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $advertisement->end_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-center text-slate-600">
                                @if ($advertisement->hasInvalidPeriod())
                                    <span class="font-medium text-red-700">Periode tidak valid</span>
                                @else
                                    {{ $advertisement->durationDays() }} hari
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700"><x-ui.money-display :amount="$advertisement->cost" /></td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ number_format($performance['total_orders'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ number_format($performance['total_quantity'], 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700"><x-ui.money-display :amount="$performance['total_sales_amount']" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums {{ $performance['profit_sign'] > 0 ? 'text-emerald-700' : ($performance['profit_sign'] < 0 ? 'text-red-700' : 'text-slate-500') }}"><x-ui.money-display :amount="$performance['estimated_profit']" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums {{ $performance['profit_after_advertising_sign'] > 0 ? 'text-emerald-700' : ($performance['profit_after_advertising_sign'] < 0 ? 'text-red-700' : 'text-slate-500') }}"><x-ui.money-display :amount="$performance['estimated_profit_after_advertising']" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">
                                @if ($performance['cost_per_order'] === null)
                                    -
                                @else
                                    <x-ui.money-display :amount="$performance['cost_per_order']" />
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">{{ $performance['sales_cost_ratio'] }}x</td>
                            <td class="px-4 py-3">
                                <x-ui.status-badge :status="$advertisement->isRunning() ? 'info' : 'success'">
                                    {{ $advertisement->status() }}
                                </x-ui.status-badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-nowrap justify-end gap-1">
                                    @if ($advertisement->isRunning())
                                        <x-ui.button type="button" variant="secondary" class="px-2.5 py-2 text-xs" x-on:click="$wire.openFinishModal({{ $advertisement->id }})">Selesaikan</x-ui.button>
                                    @endif
                                    <x-ui.icon-button label="Edit iklan" x-on:click="$wire.editAdvertisement({{ $advertisement->id }})">
                                        <x-ui.icon name="pencil" class="h-4 w-4" />
                                    </x-ui.icon-button>
                                    <x-ui.icon-button label="Hapus iklan" class="text-red-600 hover:bg-red-50 hover:text-red-700" :x-on:click="$deleteAdvertisementAction">
                                        <x-ui.icon name="trash-2" class="h-4 w-4" />
                                    </x-ui.icon-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
            <x-ui.pagination :paginator="$advertisements" />
        @endif
    </x-ui.card>

    <x-ui.modal name="advertisement-form">
        <form wire:submit="saveAdvertisement">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $editingAdvertisementId ? 'Edit Iklan' : 'Tambah Iklan' }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Catat periode dan total biaya iklan.</p>
                </div>
                <button type="button" x-on:click="$dispatch('close-advertisement-form')" class="text-slate-400 hover:text-slate-700" aria-label="Tutup form">
                    <x-ui.icon name="x" class="h-5 w-5" />
                </button>
            </div>
            <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-ui.input id="advertisement-name" label="Nama iklan" wire:model="advertisementName" error="advertisementName" placeholder="Opsional, default Iklan Shopee" />
                </div>
                <x-ui.input id="advertisement-start-date" label="Tanggal mulai" type="date" wire:model="advertisementStartDate" error="advertisementStartDate" required />
                <x-ui.money-input wire-model="advertisementCost" :value="$advertisementCost" name="advertisement_cost" label="Biaya iklan" error="advertisementCost" required />
                @if ($editingFinishedAdvertisement)
                    <div class="sm:col-span-2">
                        <x-ui.input id="advertisement-end-date" label="Tanggal selesai" type="date" wire:model="advertisementEndDate" error="advertisementEndDate" required />
                        <p class="mt-1.5 text-xs text-slate-500">Iklan selesai tidak dapat dikembalikan menjadi berjalan.</p>
                    </div>
                @endif
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-200 px-5 py-4">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-advertisement-form')">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveAdvertisement">
                    <span wire:loading.remove wire:target="saveAdvertisement">Simpan</span>
                    <span wire:loading wire:target="saveAdvertisement">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal name="finish-advertisement">
        <form wire:submit="finishAdvertisement">
            <div class="border-b border-stone-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Selesaikan Iklan</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih tanggal selesai aktual dan koreksi biaya jika diperlukan.</p>
            </div>
            <div class="grid gap-4 px-5 py-5">
                <x-ui.input id="finish-date" label="Tanggal selesai" type="date" wire:model="finishDate" error="finishDate" required />
                <x-ui.money-input wire-model="finishCost" :value="$finishCost" name="finish_cost" label="Biaya iklan aktual" error="finishCost" required />
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-200 px-5 py-4">
                <x-ui.button type="button" variant="secondary" x-on:click="$wire.cancelFinishModal()">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="finishAdvertisement">
                    <span wire:loading.remove wire:target="finishAdvertisement">Selesaikan Iklan</span>
                    <span wire:loading wire:target="finishAdvertisement">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
