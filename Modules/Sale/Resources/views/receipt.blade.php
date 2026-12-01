<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $sale->reference }} - {{ settings()->company_name }}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #eef1f5;
            font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.45;
            color: #1f2937;
        }
        .toolbar {
            max-width: 340px;
            margin: 16px auto 0;
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .toolbar button, .toolbar a {
            border: 0;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
            background: #0B5D4B;
        }
        .toolbar a.secondary { background: #6b7280; }
        .receipt {
            position: relative;
            max-width: 340px;
            margin: 12px auto 24px;
            padding: 18px 16px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .08);
        }
        .brand { text-align: center; }
        .brand h1 { margin: 0; font-size: 18px; letter-spacing: .5px; }
        .brand p { margin: 2px 0 0; font-size: 11px; color: #4b5563; }
        .title {
            margin: 12px 0 8px;
            text-align: center;
            font-weight: 600;
            letter-spacing: 1px;
            font-size: 11px;
            text-transform: uppercase;
            color: #0B5D4B;
        }
        .meta { width: 100%; font-size: 11px; border-collapse: collapse; }
        .meta td { padding: 1px 0; vertical-align: top; }
        .meta td:first-child { width: 34%; color: #6b7280; }
        .rule { border: 0; border-top: 1px dashed #cbd5e1; margin: 8px 0; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items td { padding: 3px 0; vertical-align: top; }
        table.items .qty { color: #6b7280; font-size: 11px; }
        .r { text-align: right; white-space: nowrap; }
        table.totals { width: 100%; border-collapse: collapse; }
        table.totals td { padding: 2px 0; }
        table.totals tr.grand td { font-weight: 700; font-size: 14px; padding-top: 6px; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; }
        .badge.paid { background: #dcfce7; color: #166534; }
        .badge.partial { background: #fef3c7; color: #92400e; }
        .badge.unpaid { background: #fee2e2; color: #991b1b; }
        .void-banner {
            margin-bottom: 10px;
            padding: 6px 8px;
            text-align: center;
            font-weight: 700;
            letter-spacing: 1px;
            color: #991b1b;
            background: #fee2e2;
            border: 1px solid #fecaca;
            border-radius: 4px;
        }
        .barcode { text-align: center; margin-top: 10px; }
        .thanks { text-align: center; margin-top: 8px; font-size: 11px; color: #4b5563; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .receipt { box-shadow: none; margin: 0; padding: 0; max-width: none; border-radius: 0; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <button type="button" onclick="window.print()">Cetak Nota</button>
    <a href="{{ route('sales.show', $sale->id) }}" class="secondary">Detail Transaksi</a>
</div>

<div class="receipt">
    @if($sale->status === 'Cancelled')
        <div class="void-banner">DIBATALKAN (VOID)</div>
    @endif

    <div class="brand">
        <h1>{{ settings()->company_name }}</h1>
        <p>
            {{ settings()->company_address }}<br>
            {{ settings()->company_phone }}
        </p>
    </div>

    <div class="title">Nota Penjualan</div>

    <table class="meta">
        <tr><td>No. Nota</td><td>{{ $sale->reference }}</td></tr>
        <tr><td>Tanggal</td><td>{{ \Carbon\Carbon::parse($sale->date)->format('d M Y') }}</td></tr>
        <tr><td>Pelanggan</td><td>{{ $sale->customer_name }}</td></tr>
    </table>

    <hr class="rule">

    <table class="items">
        @foreach($sale->saleDetails as $detail)
            <tr>
                <td>
                    {{ $detail->product_name }}
                    <div class="qty">{{ $detail->quantity }} x {{ format_currency($detail->price) }}</div>
                </td>
                <td class="r">{{ format_currency($detail->sub_total) }}</td>
            </tr>
        @endforeach
    </table>

    <hr class="rule">

    <table class="totals">
        @if($sale->tax_percentage)
            <tr><td>Pajak ({{ $sale->tax_percentage }}%)</td><td class="r">{{ format_currency($sale->tax_amount) }}</td></tr>
        @endif
        @if($sale->discount_percentage)
            <tr><td>Diskon ({{ $sale->discount_percentage }}%)</td><td class="r">- {{ format_currency($sale->discount_amount) }}</td></tr>
        @endif
        @if($sale->shipping_amount)
            <tr><td>Ongkos Kirim</td><td class="r">{{ format_currency($sale->shipping_amount) }}</td></tr>
        @endif
        <tr class="grand"><td>TOTAL</td><td class="r">{{ format_currency($sale->total_amount) }}</td></tr>
        <tr><td>Metode Bayar</td><td class="r">{{ $sale->payment_method }}</td></tr>
        <tr><td>Dibayar</td><td class="r">{{ format_currency($sale->paid_amount) }}</td></tr>
        @if($sale->due_amount > 0)
            <tr><td>Sisa Tagihan</td><td class="r">{{ format_currency($sale->due_amount) }}</td></tr>
        @endif
        <tr>
            <td>Status Bayar</td>
            <td class="r">
                @if($sale->payment_status === 'Paid')
                    <span class="badge paid">LUNAS</span>
                @elseif($sale->payment_status === 'Partial')
                    <span class="badge partial">SEBAGIAN</span>
                @else
                    <span class="badge unpaid">BELUM LUNAS</span>
                @endif
            </td>
        </tr>
    </table>

    @if($sale->status === 'Cancelled' && $sale->cancel_reason)
        <hr class="rule">
        <div style="font-size: 11px;">Alasan pembatalan: {{ $sale->cancel_reason }}</div>
    @endif

    <hr class="rule">

    <div class="barcode">
        {!! \Milon\Barcode\Facades\DNS1DFacade::getBarcodeSVG($sale->reference, 'C128', 1, 25, 'black', false) !!}
    </div>

    <div class="thanks">
        Terima kasih telah berbelanja di {{ settings()->company_name }}.<br>
        Barang yang sudah dibeli tidak dapat ditukar atau dikembalikan.
    </div>
</div>

@if(request()->boolean('print'))
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif

</body>
</html>
