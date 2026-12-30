@php
    $salesSummary = $analytics['sales_summary'];
    $statusSummary = $analytics['status_summary'];
    $chartPoints = $analytics['chart']['points'];
    $statusLabels = [
        'pending' => 'Belum Diproses',
        'packing' => 'Packing',
        'shipped' => 'Dikirim',
        'received' => 'Diterima',
        'paid' => 'Lunas',
        'cancelled' => 'Cancel',
    ];
    $statusColors = [
        'pending' => 'bg-slate-400',
        'packing' => 'bg-amber-500',
        'shipped' => 'bg-sky-500',
        'received' => 'bg-indigo-500',
        'paid' => 'bg-emerald-600',
        'cancelled' => 'bg-red-500',
    ];
    $statusBadgeColors = [
        'pending' => 'neutral',
        'packing' => 'warning',
        'shipped' => 'info',
        'received' => 'info',
        'paid' => 'success',
        'cancelled' => 'danger',
    ];
    $toCents = static function (string $amount): int {
        $negative = str_starts_with($amount, '-');
        $unsigned = ltrim($amount, '-+');
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '0');
        $cents = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$cents : $cents;
    };
    $formatChartAmount = static function (int $cents): string {
        return ($cents < 0 ? '-' : '').'Rp '.number_format(intdiv(abs($cents), 100), 0, ',', '.');
    };
    $chartValues = collect($chartPoints)->flatMap(fn (array $point): array => [
        $toCents((string) $point['sales_amount']),
        $toCents((string) $point['estimated_profit']),
    ]);
    $chartMin = min(0, $chartValues->min() ?? 0);
    $chartMax = max(0, $chartValues->max() ?? 0);
    $chartRange = max($chartMax - $chartMin, 1);
    $plotLeft = 72;
    $plotTop = 18;
    $plotBottom = 226;
    $plotHeight = $plotBottom - $plotTop;
    $plotWidth = 900;
    $groupWidth = $plotWidth / max(count($chartPoints), 1);
    $barWidth = min(18, max(4, ($groupWidth - 10) / 2));
    $zeroY = $plotBottom - ((0 - $chartMin) / $chartRange * $plotHeight);
    $labelStep = max(1, (int) ceil(count($chartPoints) / 10));
    $granularityLabels = [
        'day' => 'Penjualan Harian',
        'week' => 'Penjualan Mingguan',
        'month' => 'Penjualan Bulanan',
    ];
    $totalIncomingOrders = max($salesSummary['incoming_orders'], 1);
    $activeAdvertisements = $analytics['active_advertisements'] ?? collect();
    $activeAdvertisementPerformances = $analytics['active_advertisement_performances'] ?? collect();
@endphp

<div>
    <x-ui.page-heading title="Dashboard" description="Ringkasan operasional Arifa Management.">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <label for="dashboard-platform" class="text-xs font-medium text-slate-500">Platform</label>
            <x-ui.select id="dashboard-platform" wire:model.live="platformFilter" aria-label="Filter platform dashboard">
                <option value="">Semua Platform</option>
                <option value="shopee">Shopee</option>
                <option value="tiktok">TikTok</option>
            </x-ui.select>
            <label for="dashboard-period" class="text-xs font-medium text-slate-500">Periode</label>
            <x-ui.select id="dashboard-period" wire:model.live="period" aria-label="Filter periode dashboard">
                <option value="today">Hari Ini</option>
                <option value="yesterday">Kemarin</option>
                <option value="last_7_days">7 Hari Terakhir</option>
                <option value="this_month">Bulan Ini</option>
                <option value="last_month">Bulan Lalu</option>
                <option value="custom">Custom Range</option>
            </x-ui.select>
        </div>
    </x-ui.page-heading>

    <x-ui.card class="mb-6 p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
            <x-ui.input id="dashboard-custom-start" label="Tanggal mulai" type="date" wire:model.live="customStartDate" />
            <x-ui.input id="dashboard-custom-end" label="Tanggal selesai" type="date" wire:model.live="customEndDate" />
            <x-ui.button type="button" variant="secondary" wire:click="resetPeriodFilter">Reset Filter</x-ui.button>
        </div>
        @if ($customStartDate && $customEndDate && $customStartDate > $customEndDate)
            <p class="mt-2 text-xs text-red-600">Tanggal mulai tidak boleh melebihi tanggal selesai.</p>
        @endif
    </x-ui.card>

    <div class="mb-6 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
        <span>Periode pesanan: <strong class="font-semibold text-slate-700">{{ $periodLabel }}</strong></span>
        <span aria-hidden="true">·</span>
        <span>Dana cair memakai tanggal pencairan.</span>
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total Penjualan</p>
            <p class="mt-1 text-lg font-semibold text-slate-900"><x-ui.money-display :amount="$salesSummary['net_sales']" /></p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total Pesanan Masuk</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($salesSummary['incoming_orders'], 0, ',', '.') }}</p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Total Barang Terjual</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($salesSummary['total_quantity'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Pesanan Lunas</p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Belum Lunas</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($salesSummary['unpaid_orders'], 0, ',', '.') }}</p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Estimasi Keuntungan</p>
            <p class="mt-1 text-lg font-semibold {{ $toCents((string) $salesSummary['estimated_profit']) > 0 ? 'text-emerald-700' : ($toCents((string) $salesSummary['estimated_profit']) < 0 ? 'text-red-700' : 'text-slate-500') }}"><x-ui.money-display :amount="$salesSummary['estimated_profit']" /></p>
        </x-ui.card>
        <x-ui.card class="p-4">
            <p class="text-xs font-medium text-slate-500">Pesanan Cancel</p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($salesSummary['cancelled_orders'], 0, ',', '.') }}</p>
        </x-ui.card>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="p-5">
            <p class="text-sm font-medium text-slate-600">Total Dana Cair</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900"><x-ui.money-display :amount="$analytics['cash_received']" /></p>
            <p class="mt-2 text-xs text-slate-500">Pesanan Lunas berdasarkan tanggal dana cair, bukan tanggal pesanan.</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-sm font-medium text-slate-600">Total Biaya Iklan</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900"><x-ui.money-display :amount="$analytics['advertising_cost']" /></p>
            <p class="mt-2 text-xs text-slate-500">Biaya dihitung satu kali berdasarkan tanggal mulai iklan.</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-sm font-medium text-slate-600">Keuntungan Setelah Iklan</p>
            <p class="mt-2 text-2xl font-semibold {{ $toCents((string) $analytics['estimated_profit_after_advertising']) > 0 ? 'text-emerald-700' : ($toCents((string) $analytics['estimated_profit_after_advertising']) < 0 ? 'text-red-700' : 'text-slate-500') }}"><x-ui.money-display :amount="$analytics['estimated_profit_after_advertising']" /></p>
            <p class="mt-2 text-xs text-slate-500">Estimasi keuntungan penjualan dikurangi biaya iklan yang tercatat pada tanggal mulai.</p>
        </x-ui.card>
    </div>

    <div class="mb-6 grid gap-4 xl:grid-cols-[1.6fr_1fr]">
        <x-ui.card class="p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                <h2 class="text-sm font-semibold text-slate-900">Tren Penjualan</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ $granularityLabels[$analytics['chart']['granularity']] ?? 'Tren Penjualan' }} · Cancel dikecualikan</p>
                </div>
                <div class="flex gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-600"></span>Penjualan</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-sky-500"></span>Keuntungan</span>
                </div>
            </div>
            @if (! $analytics['chart']['has_data'])
                <x-ui.empty-state title="Belum ada transaksi" description="Tidak ada penjualan pada periode yang dipilih." />
            @else
                <div class="relative mt-5 overflow-x-auto" x-data="{ tooltip: null, focused: false }" x-on:click.outside="tooltip = null">
                    <svg viewBox="0 0 1000 270" class="h-72 min-w-[720px] w-full" role="img" aria-label="Grafik batang tren penjualan">
                        @for ($tick = 0; $tick <= 4; $tick++)
                            @php
                                $tickValue = $chartMin + intdiv($chartRange * $tick, 4);
                                $tickY = $plotBottom - (($tickValue - $chartMin) / $chartRange * $plotHeight);
                            @endphp
                            <line x1="{{ $plotLeft }}" y1="{{ $tickY }}" x2="{{ $plotLeft + $plotWidth }}" y2="{{ $tickY }}" stroke="{{ $tick === 0 && $chartMin <= 0 && $chartMax >= 0 ? '#94a3b8' : '#e7e5e4' }}" stroke-width="{{ $tick === 0 && $chartMin <= 0 && $chartMax >= 0 ? '1' : '.7' }}" stroke-dasharray="{{ $tick === 0 && $chartMin <= 0 && $chartMax >= 0 ? '' : '3 4' }}" />
                            <text x="{{ $plotLeft - 10 }}" y="{{ $tickY + 4 }}" text-anchor="end" class="fill-slate-400 text-[10px]">{{ $formatChartAmount($tickValue) }}</text>
                        @endfor

                        @foreach ($chartPoints as $index => $point)
                            @php
                                $centerX = $plotLeft + ($index * $groupWidth) + ($groupWidth / 2);
                                $salesValue = $toCents((string) $point['sales_amount']);
                                $profitValue = $toCents((string) $point['estimated_profit']);
                                $salesY = $plotBottom - (($salesValue - $chartMin) / $chartRange * $plotHeight);
                                $profitY = $plotBottom - (($profitValue - $chartMin) / $chartRange * $plotHeight);
                                $salesBarY = min($salesY, $zeroY);
                                $profitBarY = min($profitY, $zeroY);
                                $salesBarHeight = max(abs($zeroY - $salesY), .75);
                                $profitBarHeight = max(abs($zeroY - $profitY), .75);
                                $showLabel = $index % $labelStep === 0 || $index === count($chartPoints) - 1;
                                $tooltipData = [
                                    'label' => $point['label'],
                                    'sales' => $formatChartAmount($salesValue),
                                    'profit' => $formatChartAmount($profitValue),
                                ];
                            @endphp
                            <g
                                tabindex="0"
                                role="img"
                                aria-label="{{ $point['label'] }}. Penjualan {{ $formatChartAmount($salesValue) }}. Estimasi keuntungan {{ $formatChartAmount($profitValue) }}"
                                x-on:mouseenter="tooltip = @js($tooltipData)"
                                x-on:mouseleave="if (! focused) tooltip = null"
                                x-on:focus="focused = true; tooltip = @js($tooltipData)"
                                x-on:blur="focused = false; tooltip = null"
                                x-on:click.stop="tooltip = @js($tooltipData)"
                                class="cursor-pointer outline-none"
                            >
                                <rect x="{{ $centerX - $barWidth - 1 }}" y="{{ $salesBarY }}" width="{{ $barWidth }}" height="{{ $salesBarHeight }}" rx="1.5" fill="#059669">
                                    <title>{{ $point['label'] }} · Penjualan: {{ $formatChartAmount($salesValue) }} · Keuntungan: {{ $formatChartAmount($profitValue) }}</title>
                                </rect>
                                <rect x="{{ $centerX + 1 }}" y="{{ $profitBarY }}" width="{{ $barWidth }}" height="{{ $profitBarHeight }}" rx="1.5" fill="#3b82f6">
                                    <title>{{ $point['label'] }} · Estimasi keuntungan: {{ $formatChartAmount($profitValue) }}</title>
                                </rect>
                                @if ($showLabel)
                                    <text x="{{ $centerX }}" y="{{ $plotBottom + 24 }}" text-anchor="middle" class="fill-slate-400 text-[10px]">{{ $point['label'] }}</text>
                                @endif
                            </g>
                        @endforeach
                        <line x1="{{ $plotLeft }}" y1="{{ $zeroY }}" x2="{{ $plotLeft + $plotWidth }}" y2="{{ $zeroY }}" stroke="#64748b" stroke-width="1.2" />
                    </svg>
                    <div x-cloak x-show="tooltip" x-transition class="pointer-events-none absolute left-1/2 top-2 z-10 -translate-x-1/2 rounded-lg border border-stone-200 bg-white px-3 py-2 text-xs shadow-lg">
                        <p class="font-semibold text-slate-800" x-text="tooltip?.label"></p>
                        <p class="mt-1 text-emerald-700">Penjualan: <span x-text="tooltip?.sales"></span></p>
                        <p class="text-blue-600">Keuntungan: <span x-text="tooltip?.profit"></span></p>
                    </div>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card class="p-5">
            <h2 class="text-sm font-semibold text-slate-900">Status Pesanan</h2>
            <p class="mt-1 text-xs text-slate-500">Berdasarkan tanggal pesanan dan status saat ini.</p>
            <div class="mt-5 space-y-3">
                @foreach ($statusLabels as $status => $label)
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-3 text-xs">
                            <span class="flex items-center gap-2 text-slate-600"><span class="h-2 w-2 rounded-full {{ $statusColors[$status] }}"></span>{{ $label }}</span>
                            <span class="font-semibold text-slate-800">{{ number_format($statusSummary[$status], 0, ',', '.') }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-stone-100">
                            <div class="h-full rounded-full {{ $statusColors[$status] }}" style="width: {{ min(100, ($statusSummary[$status] / $totalIncomingOrders) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    <div class="mb-6 grid gap-4 xl:grid-cols-[1.4fr_1fr]">
        <x-ui.card class="overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Penjualan Terbaru</h2>
                    <p class="mt-1 text-xs text-slate-500">Maksimal 5 penjualan pada periode aktif.</p>
                </div>
                <a href="{{ $platformFilter === '' ? route('sales.index') : route('sales.platform', ['platform' => $platformFilter]) }}" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">Lihat Semua</a>
            </div>
            @if ($analytics['recent_sales']->isEmpty())
                <x-ui.empty-state title="Belum ada penjualan" description="Tidak ada penjualan pada periode yang dipilih." />
            @else
                <x-ui.table>
                    <thead class="bg-stone-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-center">No</th>
                            <th class="px-4 py-3">Platform</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Nama Pemesan</th>
                            <th class="px-4 py-3">Kode Barang</th>
                            <th class="px-4 py-3 text-right">Terjual</th>
                            <th class="px-4 py-3 text-right">Keuntungan</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-sm">
                        @foreach ($analytics['recent_sales'] as $sale)
                            <tr wire:key="dashboard-sale-{{ $sale->id }}">
                                <td class="px-4 py-3 text-center text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $sale->platform->label() }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $sale->order_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $sale->customer_name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $sale->product_code }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right"><x-ui.money-display :amount="$sale->sale_amount" /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right {{ $toCents($sale->estimated_profit) > 0 ? 'text-emerald-700' : ($toCents($sale->estimated_profit) < 0 ? 'text-red-700' : 'text-slate-500') }}"><x-ui.money-display :amount="$sale->estimated_profit" /></td>
                                <td class="px-4 py-3"><x-ui.status-badge :status="$statusBadgeColors[$sale->status->value]">{{ $sale->status->label() }}</x-ui.status-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
            @endif
        </x-ui.card>

        <x-ui.card class="p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Iklan Berjalan</h2>
                    <p class="mt-1 text-xs text-slate-500">Tracking sejak tanggal mulai hingga hari ini · filter Lunas.</p>
                </div>
                <a href="{{ $platformFilter === '' ? route('advertisements.index') : route('advertisements.platform', ['platform' => $platformFilter]) }}" class="text-xs font-medium text-emerald-700 hover:text-emerald-800">Lihat Iklan</a>
            </div>
            @if ($activeAdvertisements->isEmpty())
                <x-ui.empty-state title="Tidak ada iklan berjalan" description="Buat iklan baru untuk melihat tracking performanya." />
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($activeAdvertisements as $advertisement)
                        @php($performance = $activeAdvertisementPerformances->get($advertisement->id))
                        <div class="border-b border-stone-100 pb-4 last:border-0 last:pb-0">
                            <p class="text-base font-semibold text-slate-900">{{ $advertisement->displayName() }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $advertisement->platform->label() }} · Mulai {{ $advertisement->start_date->format('d/m/Y') }} · {{ $advertisement->durationDays() }} hari berjalan</p>
                            <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                <div><p class="text-xs text-slate-500">Biaya Iklan</p><p class="mt-1 font-semibold text-slate-800"><x-ui.money-display :amount="$advertisement->cost" /></p></div>
                                <div><p class="text-xs text-slate-500">Total Pesanan Lunas</p><p class="mt-1 font-semibold text-slate-800">{{ number_format($performance['total_orders'], 0, ',', '.') }}</p></div>
                                <div><p class="text-xs text-slate-500">Penjualan</p><p class="mt-1 font-semibold text-slate-800"><x-ui.money-display :amount="$performance['total_sales_amount']" /></p></div>
                                <div><p class="text-xs text-slate-500">Keuntungan Setelah Iklan</p><p class="mt-1 font-semibold text-slate-800"><x-ui.money-display :amount="$performance['estimated_profit_after_advertising']" /></p></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>
</div>
