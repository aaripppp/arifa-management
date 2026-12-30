<div>
    <x-ui.page-heading :title="'Penjualan '.$platformLabel" description="Kelola pesanan dan status penjualan Arifa Collection.">
        <div class="flex flex-col gap-2 sm:flex-row">
            <x-ui.button type="button" variant="secondary" wire:click="exportPdf" wire:loading.attr="disabled" wire:target="exportPdf">
                <x-ui.icon name="file-text" class="h-4 w-4" />
                <span wire:loading.remove wire:target="exportPdf">Export PDF</span>
                <span wire:loading wire:target="exportPdf">Mengekspor...</span>
            </x-ui.button>
            <x-ui.button type="button" x-on:click="$wire.openCreateModal()">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah Penjualan
            </x-ui.button>
        </div>
    </x-ui.page-heading>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total Pesanan Masuk</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format((int) ($summary->valid_orders ?? 0), 0, ',', '.') }}</p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total barang terjual</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format((int) ($summary->valid_quantity ?? 0), 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Pesanan Lunas</p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total nominal terjual</p>
            <p class="mt-1 text-lg font-semibold text-slate-900"><x-ui.money-display :amount="$summary->valid_amount ?? '0'" /></p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Estimasi keuntungan</p>
            <p class="mt-1 text-lg font-semibold text-slate-900"><x-ui.money-display :amount="$summary->valid_profit ?? '0'" /></p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Pesanan Cancel</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format((int) ($summary->cancelled_orders ?? 0), 0, ',', '.') }}</p>
        </x-ui.card>
    </div>

    <x-ui.card class="overflow-hidden">
        <div class="border-b border-stone-200 p-4">
            <div class="grid gap-3 lg:grid-cols-[1.25fr_1.25fr_1fr_1fr_1fr_auto]">
                <x-ui.input id="search-name" wire:model.live.debounce.300ms="searchName" placeholder="Cari nama pemesan" aria-label="Cari nama pemesan" />
                <x-ui.input id="search-product-code" wire:model.live.debounce.300ms="searchProductCode" placeholder="Cari kode barang" aria-label="Cari kode barang" />
                <x-ui.input id="start-date" type="date" wire:model.live="startDate" aria-label="Tanggal mulai" />
                <x-ui.input id="end-date" type="date" wire:model.live="endDate" aria-label="Tanggal selesai" />
                <x-ui.select id="status-filter" wire:model.live="statusFilter" aria-label="Filter status">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $saleStatus)
                        <option value="{{ $saleStatus->value }}">{{ $saleStatus->label() }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.button type="button" variant="secondary" wire:click="resetFilters">Reset</x-ui.button>
            </div>
            <div class="mt-3 flex items-center justify-between gap-3">
                <p class="text-xs text-slate-500">{{ $sales->total() }} data ditemukan</p>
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

        @if ($sales->isEmpty())
            <x-ui.empty-state title="Belum ada penjualan" description="Tambahkan penjualan baru atau ubah filter pencarian Anda." />
        @else
            <x-ui.table>
                <thead class="bg-stone-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3 text-center">No</th>
                        <th class="whitespace-nowrap px-4 py-3">Tanggal</th>
                        <th class="min-w-40 whitespace-nowrap px-4 py-3">Nama Pemesan</th>
                        <th class="whitespace-nowrap px-4 py-3">Kode Barang</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Jumlah</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Terjual</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Estimasi Keuntungan</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Packing</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Kirim</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Diterima</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Lunas</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Cancel</th>
                        <th class="whitespace-nowrap px-4 py-3">Tanggal Dana Masuk</th>
                        <th class="min-w-40 px-4 py-3">Keterangan</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-sm">
                    @foreach ($sales as $sale)
                        @php
                            $rank = [
                                'pending' => 0,
                                'packing' => 1,
                                'shipped' => 2,
                                'received' => 3,
                                'paid' => 4,
                                'cancelled' => -1,
                            ][$sale->status->value];
                            $cancelled = $sale->status === \App\SaleStatus::Cancelled;
                            $paid = $sale->status === \App\SaleStatus::Paid;
                            $deleteSaleMessage = json_encode(
                                'Pesanan '.$sale->customer_name.' akan dihapus permanen.',
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
                            );
                            $deleteSaleAction = '$dispatch(\'confirm\', { title: \'Hapus penjualan?\', message: '.$deleteSaleMessage.', action: () => $wire.deleteSale('.$sale->id.') })';
                        @endphp
                        <tr wire:key="sale-{{ $sale->id }}" class="align-middle hover:bg-stone-50/70">
                            <td class="px-4 py-3 text-center text-slate-500">{{ ($sales->currentPage() - 1) * $sales->perPage() + $loop->iteration }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $sale->order_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $sale->customer_name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $sale->product_code }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $sale->quantity }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700"><x-ui.money-display :amount="$sale->sale_amount" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700"><x-ui.money-display :amount="$sale->estimated_profit" /></td>
                            @foreach (['packing' => 'Packing', 'shipped' => 'Kirim', 'received' => 'Diterima'] as $stage => $label)
                                <td class="px-3 py-3 text-center">
                                    <input
                                        type="checkbox"
                                        @checked($rank >= ['packing' => 1, 'shipped' => 2, 'received' => 3][$stage] && ! $cancelled)
                                        @disabled($cancelled || $paid)
                                        x-on:change="$wire.updateQuickStatus({{ $sale->id }}, '{{ $stage }}', $event.target.checked)"
                                        aria-label="{{ $label }} {{ $sale->customer_name }}"
                                        class="h-4 w-4 rounded border-stone-300 text-emerald-700 focus:ring-emerald-600/25 disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                </td>
                            @endforeach
                            <td class="px-3 py-3 text-center">
                                <input
                                    type="checkbox"
                                    @checked($paid)
                                    @disabled($cancelled)
                                    x-on:change="if ($event.target.checked) { $wire.preparePaidStatus({{ $sale->id }}) } else { $dispatch('confirm', { title: 'Koreksi status Lunas?', message: 'Tanggal dana masuk akan dikosongkan.', action: () => $wire.demotePaidSale({{ $sale->id }}), cancelAction: () => { $event.target.checked = true } }) }"
                                    aria-label="Lunas {{ $sale->customer_name }}"
                                    class="h-4 w-4 rounded border-stone-300 text-emerald-700 focus:ring-emerald-600/25 disabled:cursor-not-allowed disabled:opacity-40"
                                >
                            </td>
                            <td class="px-3 py-3 text-center">
                                <input
                                    type="checkbox"
                                    @checked($cancelled)
                                    @disabled($cancelled || $paid)
                                    x-on:change="if ($event.target.checked) { $dispatch('confirm', { title: 'Cancel penjualan?', message: @js('Pesanan '.$sale->customer_name.' akan berstatus Cancel dan tetap tersimpan.'), action: () => $wire.cancelSale({{ $sale->id }}), cancelAction: () => { $event.target.checked = false } }) }"
                                    aria-label="Cancel {{ $sale->customer_name }}"
                                    class="h-4 w-4 rounded border-stone-300 text-red-600 focus:ring-red-600/25 disabled:cursor-not-allowed disabled:opacity-40"
                                >
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $sale->funds_received_date?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="max-w-56 truncate px-4 py-3 text-slate-500" title="{{ $sale->notes }}">{{ $sale->notes ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-nowrap justify-end gap-1">
                                    <x-ui.icon-button label="Edit penjualan" x-on:click="$wire.editSale({{ $sale->id }})">
                                        <x-ui.icon name="pencil" class="h-4 w-4" />
                                    </x-ui.icon-button>
                                    <x-ui.icon-button label="Hapus penjualan" class="text-red-600 hover:bg-red-50 hover:text-red-700" :x-on:click="$deleteSaleAction">
                                        <x-ui.icon name="trash-2" class="h-4 w-4" />
                                    </x-ui.icon-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
            <x-ui.pagination :paginator="$sales" />
        @endif
    </x-ui.card>

    <x-ui.modal name="sale-form">
        <form wire:submit="saveSale">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $editingSaleId ? 'Edit Penjualan' : 'Tambah Penjualan' }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Nominal dicatat sebagai total satu pesanan.</p>
                </div>
                <button type="button" x-on:click="$dispatch('close-sale-form')" class="text-slate-400 hover:text-slate-700" aria-label="Tutup form">
                    <x-ui.icon name="x" class="h-5 w-5" />
                </button>
            </div>
            <div class="grid max-h-[70vh] gap-4 overflow-y-auto px-5 py-5 sm:grid-cols-2">
                <x-ui.input id="sale-order-date" label="Tanggal pesanan" type="date" wire:model="orderDate" error="orderDate" required />
                <x-ui.input id="sale-customer-name" label="Nama pemesan" wire:model="customerName" error="customerName" required />
                <x-ui.input id="sale-product-code" label="Kode barang" wire:model="productCode" error="productCode" required />
                <x-ui.input id="sale-quantity" label="Jumlah barang" type="number" min="1" wire:model="quantity" error="quantity" required />
                <x-ui.money-input wire-model="saleAmount" :value="$saleAmount" name="sale_amount" label="Nominal terjual" error="saleAmount" required />
                <x-ui.money-input wire-model="estimatedProfit" :value="$estimatedProfit" name="estimated_profit" label="Estimasi keuntungan" error="estimatedProfit" allow-negative required />
                <x-ui.select id="sale-status" label="Status pesanan" wire:model.live="status" error="status" required>
                    @foreach ($statuses as $saleStatus)
                        <option value="{{ $saleStatus->value }}">{{ $saleStatus->label() }}</option>
                    @endforeach
                </x-ui.select>
                @if ($status === \App\SaleStatus::Paid->value)
                    <x-ui.input id="sale-funds-date" label="Tanggal dana masuk" type="date" wire:model="fundsReceivedDate" error="fundsReceivedDate" required />
                @endif
                <div class="sm:col-span-2">
                    <x-ui.textarea id="sale-notes" label="Keterangan" wire:model="notes" error="notes" rows="3" placeholder="Opsional" />
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-200 px-5 py-4">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-sale-form')">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveSale">
                    <span wire:loading.remove wire:target="saveSale">Simpan</span>
                    <span wire:loading wire:target="saveSale">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.modal name="funds-modal">
        <form wire:submit="confirmPaidStatus">
            <div class="border-b border-stone-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Tanggal Dana Masuk</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih tanggal dana benar-benar dicairkan.</p>
            </div>
            <div class="px-5 py-5">
                <x-ui.input id="funds-date" label="Tanggal dana masuk" type="date" wire:model="fundsDate" error="fundsDate" required />
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-200 px-5 py-4">
                <x-ui.button type="button" variant="secondary" x-on:click="$wire.cancelFundsModal()">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="confirmPaidStatus">
                    <span wire:loading.remove wire:target="confirmPaidStatus">Simpan Lunas</span>
                    <span wire:loading wire:target="confirmPaidStatus">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
