<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Arifa - {{ $platformLabel ?? 'Shopee' }}</title>
    <style>
        @page {
            margin: 24px 24px 34px;
        }

        body {
            color: #1e293b;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .header {
            border-bottom: 2px solid #047857;
            margin-bottom: 14px;
            padding-bottom: 8px;
        }

        .header h1 {
            color: #047857;
            font-size: 16px;
            letter-spacing: .8px;
            margin: 0;
        }

        .header h2 {
            font-size: 11px;
            letter-spacing: .4px;
            margin: 3px 0 0;
        }

        .period {
            color: #64748b;
            font-size: 9px;
            margin-top: 5px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .sales-table {
            table-layout: fixed;
        }

        .sales-table th,
        .sales-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 4px;
            vertical-align: middle;
        }

        .sales-table thead {
            display: table-header-group;
        }

        .sales-table th {
            background: #ecfdf5;
            color: #334155;
            font-size: 8px;
            font-weight: bold;
            text-align: center;
        }

        .sales-table td {
            color: #334155;
            font-size: 8px;
        }

        .sales-table .center {
            text-align: center;
        }

        .sales-table .right {
            text-align: right;
            white-space: nowrap;
        }

        .sales-table .left {
            text-align: left;
        }

        .sales-table .customer {
            word-wrap: break-word;
        }

        .check {
            color: #047857;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            font-weight: bold;
        }

        .summary {
            page-break-inside: avoid;
            margin-top: 16px;
        }

        .summary-title {
            background: #047857;
            color: #fff;
            font-size: 9px;
            font-weight: bold;
            padding: 6px;
        }

        .summary td {
            border: 1px solid #cbd5e1;
            padding: 6px;
        }

        .summary .groups-row > td {
            border: 0;
            padding: 8px 8px 0 0;
            vertical-align: top;
            width: 50%;
        }

        .summary .groups-row > td:last-child {
            padding-left: 8px;
            padding-right: 0;
        }

        .summary-group {
            margin: 0;
            width: 100%;
        }

        .summary-group td {
            border: 1px solid #cbd5e1;
            padding: 6px;
        }

        .summary .label {
            color: #475569;
            width: 25%;
        }

        .summary .value {
            font-weight: bold;
            text-align: right;
            width: 25%;
        }

        .empty {
            border: 1px solid #cbd5e1;
            color: #64748b;
            padding: 16px;
            text-align: center;
        }

        .page-number {
            bottom: -20px;
            color: #64748b;
            font-size: 8px;
            position: fixed;
            right: 0;
        }

        .page-number:after {
            content: "Halaman " counter(page) " dari " counter(pages);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>ARIFA COLLECTION</h1>
        <h2>LAPORAN PENJUALAN</h2>
        <div class="period">Platform: <strong>{{ $platformLabel ?? 'Shopee' }}</strong></div>
        <div class="period">Periode: {{ $periodLabel }}</div>
    </div>

    @if ($sales->isEmpty())
        <div class="empty">Tidak ada penjualan untuk diexport.</div>
    @else
        <table class="sales-table">
            <colgroup>
                <col style="width: 3%">
                <col style="width: 7%">
                <col style="width: 14%">
                <col style="width: 9%">
                <col style="width: 5%">
                <col style="width: 9%">
                <col style="width: 10%">
                <col style="width: 5%">
                <col style="width: 5%">
                <col style="width: 5%">
                <col style="width: 5%">
                <col style="width: 5%">
                <col style="width: 8%">
                <col style="width: 10%">
            </colgroup>
            <thead>
                <tr>
                    <th rowspan="2">NO</th>
                    <th rowspan="2">Tanggal</th>
                    <th rowspan="2">Nama Pemesan</th>
                    <th rowspan="2">Kode Barang</th>
                    <th rowspan="2">Jumlah</th>
                    <th rowspan="2">Terjual<br>(Rp)</th>
                    <th rowspan="2">Estimasi Keuntungan<br>(Rp)</th>
                    <th colspan="5">Status</th>
                    <th rowspan="2">Tanggal Dana Masuk</th>
                    <th rowspan="2">Keterangan</th>
                </tr>
                <tr>
                    <th>Packing</th>
                    <th>Kirim</th>
                    <th>Diterima</th>
                    <th>Lunas</th>
                    <th>Cancel</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sales as $sale)
                    @php
                        $status = $sale->status;
                        $packing = in_array($status, [\App\SaleStatus::Packing, \App\SaleStatus::Shipped, \App\SaleStatus::Received, \App\SaleStatus::Paid], true);
                        $shipped = in_array($status, [\App\SaleStatus::Shipped, \App\SaleStatus::Received, \App\SaleStatus::Paid], true);
                        $received = in_array($status, [\App\SaleStatus::Received, \App\SaleStatus::Paid], true);
                        $paid = $status === \App\SaleStatus::Paid;
                        $cancelled = $status === \App\SaleStatus::Cancelled;
                    @endphp
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td class="center">{{ $sale->order_date->format('d/m/Y') }}</td>
                        <td class="left customer">{{ $sale->customer_name }}</td>
                        <td class="left">{{ $sale->product_code }}</td>
                        <td class="center">{{ $sale->quantity }}</td>
                        <td class="right"><x-ui.money-display :amount="$sale->sale_amount" /></td>
                        <td class="right"><x-ui.money-display :amount="$sale->estimated_profit" /></td>
                        <td class="center">{!! $packing ? '<span class="check">✓</span>' : '' !!}</td>
                        <td class="center">{!! $shipped ? '<span class="check">✓</span>' : '' !!}</td>
                        <td class="center">{!! $received ? '<span class="check">✓</span>' : '' !!}</td>
                        <td class="center">{!! $paid ? '<span class="check">✓</span>' : '' !!}</td>
                        <td class="center">{!! $cancelled ? '<span class="check">✓</span>' : '' !!}</td>
                        <td class="center">{{ $sale->funds_received_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="left">{{ $sale->notes ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @php
        $orderSummaryMetrics = [
            ['label' => 'Total Pesanan Masuk', 'value' => number_format((int) ($summary->total_orders ?? 0), 0, ',', '.')],
        ];
        $conditionalStatusMetrics = [
            ['label' => 'Belum Diproses', 'value' => (int) ($summary->pending_orders ?? 0)],
            ['label' => 'Packing', 'value' => (int) ($summary->packing_orders ?? 0)],
            ['label' => 'Dikirim', 'value' => (int) ($summary->shipped_orders ?? 0)],
            ['label' => 'Diterima', 'value' => (int) ($summary->received_orders ?? 0)],
        ];
        foreach ($conditionalStatusMetrics as $statusMetric) {
            if ($statusMetric['value'] > 0) {
                $orderSummaryMetrics[] = [
                    'label' => $statusMetric['label'],
                    'value' => number_format($statusMetric['value'], 0, ',', '.'),
                ];
            }
        }
        $orderSummaryMetrics[] = [
            'label' => 'Pesanan Lunas',
            'value' => number_format((int) ($summary->paid_orders ?? 0), 0, ',', '.'),
        ];
        $orderSummaryMetrics[] = [
            'label' => 'Pesanan Cancel',
            'value' => number_format((int) ($summary->cancelled_orders ?? 0), 0, ',', '.'),
        ];
        $financialSummaryMetrics = [
            ['label' => 'Total Penjualan', 'value' => $summary->net_sales ?? '0', 'money' => true],
            ['label' => 'Estimasi Keuntungan', 'value' => $summary->estimated_profit ?? '0', 'money' => true],
        ];
    @endphp
    <table class="summary">
        <tr>
            <td class="summary-title" colspan="4">RINGKASAN LAPORAN</td>
        </tr>
        <tr class="groups-row">
            <td colspan="2">
                <table class="summary-group">
                    @foreach ($orderSummaryMetrics as $metric)
                        <tr>
                            <td class="label">{{ $metric['label'] }}</td>
                            <td class="value">{{ $metric['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td colspan="2">
                <table class="summary-group">
                    @foreach ($financialSummaryMetrics as $metric)
                        <tr>
                            <td class="label">{{ $metric['label'] }}</td>
                            <td class="value"><x-ui.money-display :amount="$metric['value']" /></td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <div class="page-number"></div>
</body>
</html>
