<?php

namespace App\Livewire\Sales;

use App\Livewire\Concerns\HasMarketplacePlatform;
use App\Models\Sale;
use App\SaleStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\Response;

class SalesManagement extends Component
{
    use HasMarketplacePlatform;
    use WithPagination;

    public string $searchName = '';

    public string $searchProductCode = '';

    public ?string $startDate = null;

    public ?string $endDate = null;

    public string $statusFilter = '';

    public int $perPage = 10;

    public ?int $editingSaleId = null;

    public string $orderDate = '';

    public string $customerName = '';

    public string $productCode = '';

    public int $quantity = 1;

    public string $saleAmount = '0';

    public string $estimatedProfit = '0';

    public string $status = SaleStatus::Pending->value;

    public ?string $fundsReceivedDate = null;

    public string $notes = '';

    public ?int $fundsSaleId = null;

    public string $fundsDate = '';

    public function mount(?string $platform = null): void
    {
        $this->initializeMarketplacePlatform($platform);
    }

    public function render(): View
    {
        $platform = $this->marketplacePlatform();
        $salesQuery = $this->filteredSalesQuery();
        $summary = (clone $salesQuery)
            ->selectRaw(
                "COALESCE(COUNT(id), 0) AS valid_orders,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN quantity ELSE 0 END), 0) AS valid_quantity,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN sale_amount ELSE 0 END), 0) AS valid_amount,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN estimated_profit ELSE 0 END), 0) AS valid_profit,
                COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_orders"
            )
            ->first();

        return view('livewire.sales.sales-management', [
            'sales' => $salesQuery
                ->orderByDesc('order_date')
                ->orderByDesc('id')
                ->paginate($this->perPage),
            'summary' => $summary,
            'statuses' => SaleStatus::cases(),
            'platformLabel' => $platform->label(),
        ])->layout('components.layouts.app', ['title' => 'Penjualan '.$platform->label()]);
    }

    public function exportPdf(): Response
    {
        $this->authorizeActiveUser();
        $this->validateExportFilters();
        $platform = $this->marketplacePlatform();

        $salesQuery = $this->filteredSalesQuery();
        $sales = (clone $salesQuery)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();
        $summary = (clone $salesQuery)
            ->selectRaw(
                "COALESCE(COUNT(id), 0) AS total_orders,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END), 0) AS paid_orders,
                COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_orders,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_orders,
                COALESCE(SUM(CASE WHEN status = 'packing' THEN 1 ELSE 0 END), 0) AS packing_orders,
                COALESCE(SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END), 0) AS shipped_orders,
                COALESCE(SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END), 0) AS received_orders,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN sale_amount ELSE 0 END), 0) AS net_sales,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN estimated_profit ELSE 0 END), 0) AS estimated_profit"
            )
            ->first();

        $filename = $platform->value === 'tiktok'
            ? 'laporan-penjualan-'.$platform->value.'-'.CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d').'.pdf'
            : 'laporan-penjualan-arifa-'.CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d').'.pdf';

        $pdf = Pdf::loadView('reports.sales-pdf', [
            'sales' => $sales,
            'summary' => $summary,
            'periodLabel' => $this->exportPeriodLabel(),
            'platformLabel' => $platform->label(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf->output();
            },
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function openCreateModal(): void
    {
        $this->authorizeActiveUser();
        $this->resetSaleForm();
        $this->dispatch('open-sale-form');
    }

    public function editSale(int $saleId): void
    {
        $this->authorizeActiveUser();

        $sale = $this->findSaleOrFail($saleId);
        $this->editingSaleId = $sale->id;
        $this->orderDate = $sale->order_date->format('Y-m-d');
        $this->customerName = $sale->customer_name;
        $this->productCode = $sale->product_code;
        $this->quantity = $sale->quantity;
        $this->saleAmount = $sale->sale_amount;
        $this->estimatedProfit = $sale->estimated_profit;
        $this->status = $sale->status->value;
        $this->fundsReceivedDate = $sale->funds_received_date?->format('Y-m-d');
        $this->notes = $sale->notes ?? '';
        $this->resetValidation();
        $this->dispatch('open-sale-form');
    }

    public function saveSale(): void
    {
        $this->authorizeActiveUser();

        if ($this->status !== SaleStatus::Paid->value) {
            $this->fundsReceivedDate = null;
        }

        $validated = $this->validate($this->saleFormRules(), $this->validationMessages());
        $attributes = [
            'platform' => $this->marketplacePlatform()->value,
            'order_date' => $validated['orderDate'],
            'customer_name' => $validated['customerName'],
            'product_code' => $validated['productCode'],
            'quantity' => $validated['quantity'],
            'sale_amount' => $validated['saleAmount'],
            'estimated_profit' => $validated['estimatedProfit'],
            'status' => $validated['status'] ?: SaleStatus::Pending->value,
            'funds_received_date' => $validated['fundsReceivedDate'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];

        if ($this->editingSaleId) {
            $this->findSaleOrFail($this->editingSaleId)->update($attributes);
            $message = 'Penjualan berhasil diperbarui.';
        } else {
            Sale::create($attributes);
            $message = 'Penjualan berhasil ditambahkan.';
        }

        $this->dispatch('close-sale-form');
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: $message);
        $this->resetPage();
        $this->resetSaleForm();
    }

    public function deleteSale(int $saleId): void
    {
        $this->authorizeActiveUser();

        $this->findSaleOrFail($saleId)->delete();

        $totalRecords = $this->filteredSalesQuery()->count();

        $currentPage = $this->getPage();

        if ($currentPage > 1 && (($currentPage - 1) * $this->perPage) >= $totalRecords) {
            $this->setPage($currentPage - 1);
        }

        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Penjualan berhasil dihapus.');
    }

    public function updateQuickStatus(int $saleId, string $stage, bool $checked): void
    {
        $this->authorizeActiveUser();

        $sale = $this->findSaleOrFail($saleId);

        if ($sale->status === SaleStatus::Cancelled || $sale->status === SaleStatus::Paid) {
            $this->dispatch('toast', type: 'warning', title: 'Status tidak dapat diubah', message: 'Koreksi status Lunas atau Cancel melalui form edit.');

            return;
        }

        $targetStatus = match ($stage) {
            'packing' => $checked ? SaleStatus::Packing : SaleStatus::Pending,
            'shipped' => $checked ? SaleStatus::Shipped : SaleStatus::Packing,
            'received' => $checked ? SaleStatus::Received : SaleStatus::Shipped,
            default => null,
        };

        if (! $targetStatus) {
            return;
        }

        $sale->update([
            'status' => $targetStatus,
            'funds_received_date' => null,
        ]);
    }

    public function preparePaidStatus(int $saleId): void
    {
        $this->authorizeActiveUser();

        $sale = $this->findSaleOrFail($saleId);

        if ($sale->status === SaleStatus::Cancelled) {
            return;
        }

        $this->fundsSaleId = $sale->id;
        $this->fundsDate = '';
        $this->resetValidation();
        $this->dispatch('open-funds-modal');
    }

    public function confirmPaidStatus(): void
    {
        $this->authorizeActiveUser();

        $sale = $this->findSaleOrFail($this->fundsSaleId);
        $this->validate([
            'fundsDate' => [
                'required',
                'date',
                'after_or_equal:'.$sale->order_date->format('Y-m-d'),
            ],
        ], [
            'fundsDate.required' => 'Tanggal dana masuk wajib dipilih.',
            'fundsDate.date' => 'Tanggal dana masuk tidak valid.',
            'fundsDate.after_or_equal' => 'Tanggal dana masuk tidak boleh sebelum tanggal pesanan.',
        ]);

        $sale->update([
            'status' => SaleStatus::Paid,
            'funds_received_date' => $this->fundsDate,
        ]);

        $this->fundsSaleId = null;
        $this->fundsDate = '';
        $this->dispatch('close-funds-modal');
        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Status penjualan menjadi Lunas.');
    }

    public function cancelFundsModal(): void
    {
        $this->resetValidation();
        $this->fundsSaleId = null;
        $this->fundsDate = '';
        $this->dispatch('close-funds-modal');
    }

    public function demotePaidSale(int $saleId): void
    {
        $this->authorizeActiveUser();

        $sale = $this->findSaleOrFail($saleId);

        if ($sale->status !== SaleStatus::Paid) {
            return;
        }

        $sale->update([
            'status' => SaleStatus::Received,
            'funds_received_date' => null,
        ]);

        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Status Lunas dikoreksi menjadi Diterima.');
    }

    public function cancelSale(int $saleId): void
    {
        $this->authorizeActiveUser();

        $sale = $this->findSaleOrFail($saleId);

        if ($sale->status === SaleStatus::Paid) {
            $this->dispatch('toast', type: 'warning', title: 'Status tidak dapat diubah', message: 'Koreksi status Lunas terlebih dahulu.');

            return;
        }

        $sale->update([
            'status' => SaleStatus::Cancelled,
            'funds_received_date' => null,
        ]);

        $this->dispatch('toast', type: 'success', title: 'Berhasil', message: 'Penjualan ditandai sebagai Cancel.');
    }

    public function resetFilters(): void
    {
        $this->reset(['searchName', 'searchProductCode', 'startDate', 'endDate', 'statusFilter']);
        $this->perPage = 10;
        $this->resetPage();
    }

    public function updated(string $propertyName): void
    {
        if (in_array($propertyName, ['searchName', 'searchProductCode', 'startDate', 'endDate', 'statusFilter', 'perPage'], true)) {
            $this->resetPage();
        }

        if ($propertyName === 'perPage' && ! in_array($this->perPage, [10, 25, 50], true)) {
            $this->perPage = 10;
        }
    }

    private function filteredSalesQuery(): Builder
    {
        return Sale::query()
            ->where('platform', $this->marketplacePlatform()->value)
            ->when($this->searchName !== '', function (Builder $query): void {
                $query->where('customer_name', 'like', '%'.$this->searchName.'%');
            })
            ->when($this->searchProductCode !== '', function (Builder $query): void {
                $query->where('product_code', 'like', '%'.$this->searchProductCode.'%');
            })
            ->when($this->startDate !== null && $this->startDate !== '', function (Builder $query): void {
                $query->whereDate('order_date', '>=', $this->startDate);
            })
            ->when($this->endDate !== null && $this->endDate !== '', function (Builder $query): void {
                $query->whereDate('order_date', '<=', $this->endDate);
            })
            ->when($this->statusFilter !== '', function (Builder $query): void {
                $query->status($this->statusFilter);
            });
    }

    private function validateExportFilters(): void
    {
        $this->validate([
            'searchName' => ['nullable', 'string', 'max:255'],
            'searchProductCode' => ['nullable', 'string', 'max:255'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date', 'after_or_equal:startDate'],
            'statusFilter' => [
                'nullable',
                'string',
                Rule::in(array_map(
                    static fn (SaleStatus $status): string => $status->value,
                    SaleStatus::cases(),
                )),
            ],
        ], [
            'startDate.date' => 'Tanggal mulai tidak valid.',
            'endDate.date' => 'Tanggal selesai tidak valid.',
            'endDate.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'statusFilter.in' => 'Status penjualan tidak valid.',
        ]);
    }

    private function exportPeriodLabel(): string
    {
        if (blank($this->startDate) && blank($this->endDate)) {
            return 'Semua Periode';
        }

        $startDate = filled($this->startDate)
            ? CarbonImmutable::parse($this->startDate)->format('d/m/Y')
            : null;
        $endDate = filled($this->endDate)
            ? CarbonImmutable::parse($this->endDate)->format('d/m/Y')
            : null;

        if ($startDate !== null && $endDate !== null) {
            return $startDate.' – '.$endDate;
        }

        return $startDate !== null ? 'Dari '.$startDate : 'Sampai '.$endDate;
    }

    /**
     * Map Sale::validationRules() to the Livewire form property names.
     *
     * @return array<string, array<int, mixed>>
     */
    private function saleFormRules(): array
    {
        $rules = Sale::validationRules();

        return [
            'orderDate' => $rules['order_date'],
            'customerName' => $rules['customer_name'],
            'productCode' => $rules['product_code'],
            'quantity' => $rules['quantity'],
            'saleAmount' => $rules['sale_amount'],
            'estimatedProfit' => $rules['estimated_profit'],
            'status' => $rules['status'],
            'fundsReceivedDate' => array_map(
                fn (mixed $rule): mixed => is_string($rule) ? str_replace('order_date', 'orderDate', $rule) : $rule,
                $rules['funds_received_date'],
            ),
            'notes' => $rules['notes'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'orderDate.required' => 'Tanggal pesanan wajib diisi.',
            'customerName.required' => 'Nama pemesan wajib diisi.',
            'productCode.required' => 'Kode barang wajib diisi.',
            'quantity.required' => 'Jumlah barang wajib diisi.',
            'quantity.integer' => 'Jumlah barang harus berupa angka bulat.',
            'quantity.min' => 'Jumlah barang minimal 1.',
            'saleAmount.required' => 'Nominal terjual wajib diisi.',
            'saleAmount.numeric' => 'Nominal terjual harus berupa angka.',
            'saleAmount.min' => 'Nominal terjual minimal Rp 0.',
            'estimatedProfit.required' => 'Estimasi keuntungan wajib diisi.',
            'estimatedProfit.numeric' => 'Estimasi keuntungan harus berupa angka.',
            'status.enum' => 'Status penjualan tidak valid.',
            'fundsReceivedDate.required_if' => 'Tanggal dana masuk wajib diisi untuk status Lunas.',
            'fundsReceivedDate.prohibited_unless' => 'Tanggal dana masuk hanya boleh diisi untuk status Lunas.',
            'fundsReceivedDate.after_or_equal' => 'Tanggal dana masuk tidak boleh sebelum tanggal pesanan.',
        ];
    }

    private function resetSaleForm(): void
    {
        $this->resetValidation();
        $this->editingSaleId = null;
        $this->orderDate = now()->toDateString();
        $this->customerName = '';
        $this->productCode = '';
        $this->quantity = 1;
        $this->saleAmount = '0';
        $this->estimatedProfit = '0';
        $this->status = SaleStatus::Pending->value;
        $this->fundsReceivedDate = null;
        $this->notes = '';
    }

    private function findSaleOrFail(int $saleId): Sale
    {
        return Sale::query()
            ->whereKey($saleId)
            ->where('platform', $this->marketplacePlatform()->value)
            ->firstOrFail();
    }

    private function authorizeActiveUser(): void
    {
        abort_unless(Auth::check() && Auth::user()?->is_active, 403);
    }
}
