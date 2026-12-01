@extends('layouts.app')

@section('title', 'Beranda')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item active">Beranda</li>
    </ol>
@endsection

@section('content')
    @php
        $lowStockCount = auth()->user()->can('access_products')
            ? \Modules\Product\Entities\Product::whereColumn('product_quantity', '<=', 'product_stock_alert')->count()
            : null;
        $pendingRequests = auth()->user()->can('access_product_requests')
            ? \Modules\ProductRequest\Entities\ProductRequest::where('status', 'Pending')->count()
            : null;
        $pendingPurchases = auth()->user()->can('approve_purchases')
            ? \Modules\Purchase\Entities\Purchase::where('status', 'Pending')->count()
            : null;
        $awaitingReceipt = auth()->user()->can('complete_purchases')
            ? \Modules\Purchase\Entities\Purchase::where('status', 'Approved')->count()
            : null;
    @endphp

    <div class="container-fluid">
        <div class="tu-welcome">
            <div>
                <h2>Selamat datang, {{ auth()->user()->name }}</h2>
                <p>{{ now()->locale('id')->translatedFormat('l, d F Y') }} &middot; {{ settings()->company_name }}</p>
            </div>
            @can('create_pos_sales')
                <a href="{{ route('app.pos.index') }}" class="btn btn-gold btn-lg">
                    <i class="bi bi-cart mr-1"></i> Buka Kasir
                </a>
            @endcan
        </div>

        <div class="row mb-4">
            @can('show_total_stats')
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card h-100"><div class="tu-stat">
                        <div class="tu-icon"><i class="bi bi-bar-chart"></i></div>
                        <div><div class="tu-value">{{ format_currency($revenue) }}</div><div class="tu-label">Pendapatan</div></div>
                    </div></div>
                </div>
                <div class="col-md-6 col-lg-3 mb-3">
                    <div class="card h-100"><div class="tu-stat">
                        <div class="tu-icon gold"><i class="bi bi-trophy"></i></div>
                        <div><div class="tu-value">{{ format_currency($profit) }}</div><div class="tu-label">Laba</div></div>
                    </div></div>
                </div>
            @endcan

            @if(!is_null($lowStockCount))
                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="{{ route('stock-report.index', ['stock_status' => 'low']) }}" style="text-decoration:none;color:inherit;">
                        <div class="card h-100"><div class="tu-stat">
                            <div class="tu-icon red"><i class="bi bi-exclamation-triangle"></i></div>
                            <div><div class="tu-value">{{ $lowStockCount }}</div><div class="tu-label">Stok menipis</div></div>
                        </div></div>
                    </a>
                </div>
            @endif

            @if(!is_null($pendingRequests))
                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="{{ route('product-requests.index') }}" style="text-decoration:none;color:inherit;">
                        <div class="card h-100"><div class="tu-stat">
                            <div class="tu-icon blue"><i class="bi bi-inbox"></i></div>
                            <div><div class="tu-value">{{ $pendingRequests }}</div><div class="tu-label">Permohonan menunggu</div></div>
                        </div></div>
                    </a>
                </div>
            @endif

            @if(!is_null($pendingPurchases))
                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="{{ route('purchases.index') }}" style="text-decoration:none;color:inherit;">
                        <div class="card h-100"><div class="tu-stat">
                            <div class="tu-icon gold"><i class="bi bi-hourglass-split"></i></div>
                            <div><div class="tu-value">{{ $pendingPurchases }}</div><div class="tu-label">Pembelian perlu disetujui</div></div>
                        </div></div>
                    </a>
                </div>
            @endif

            @if(!is_null($awaitingReceipt))
                <div class="col-md-6 col-lg-3 mb-3">
                    <a href="{{ route('purchases.index') }}" style="text-decoration:none;color:inherit;">
                        <div class="card h-100"><div class="tu-stat">
                            <div class="tu-icon"><i class="bi bi-box-seam"></i></div>
                            <div><div class="tu-value">{{ $awaitingReceipt }}</div><div class="tu-label">Menunggu barang diterima</div></div>
                        </div></div>
                    </a>
                </div>
            @endif
        </div>

        <div class="row mb-4">
            @can('create_pos_sales')
                <div class="col-md-6 col-lg-3 mb-3">
                    <a class="tu-tile" href="{{ route('app.pos.index') }}">
                        <div class="tu-icon"><i class="bi bi-cart-check"></i></div>
                        <div><strong>Kasir</strong><span>Catat penjualan baru</span></div>
                    </a>
                </div>
            @endcan
            @can('create_product_requests')
                <div class="col-md-6 col-lg-3 mb-3">
                    <a class="tu-tile" href="{{ route('product-requests.create') }}">
                        <div class="tu-icon"><i class="bi bi-journal-plus"></i></div>
                        <div><strong>Catat Permohonan</strong><span>Barang yang diminta pembeli</span></div>
                    </a>
                </div>
            @endcan
            @can('create_purchases')
                <div class="col-md-6 col-lg-3 mb-3">
                    <a class="tu-tile" href="{{ route('purchases.create') }}">
                        <div class="tu-icon"><i class="bi bi-bag-plus"></i></div>
                        <div><strong>Ajukan Pembelian</strong><span>Stok masuk dari supplier</span></div>
                    </a>
                </div>
            @endcan
            @can('access_products')
                <div class="col-md-6 col-lg-3 mb-3">
                    <a class="tu-tile" href="{{ route('products.index') }}">
                        <div class="tu-icon"><i class="bi bi-boxes"></i></div>
                        <div><strong>Daftar Produk</strong><span>Lihat stok dan harga</span></div>
                    </a>
                </div>
            @endcan
        </div>

        @can('show_weekly_sales_purchases|show_month_overview')
        <div class="row mb-4">
            @can('show_weekly_sales_purchases')
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header">
                        Penjualan dan Pembelian 7 Hari Terakhir
                    </div>
                    <div class="card-body">
                        <canvas id="salesPurchasesChart"></canvas>
                    </div>
                </div>
            </div>
            @endcan
            @can('show_month_overview')
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header">
                        Ringkasan {{ now()->locale('id')->translatedFormat('F Y') }}
                    </div>
                    <div class="card-body d-flex justify-content-center">
                        <div class="chart-container" style="position: relative; height:auto; width:280px">
                            <canvas id="currentMonthChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            @endcan
        </div>
        @endcan

        @can('show_monthly_cashflow')
        <div class="row mb-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        Arus Kas Bulanan (Pembayaran Keluar dan Masuk)
                    </div>
                    <div class="card-body">
                        <canvas id="paymentChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        @endcan
    </div>
@endsection

@section('third_party_scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.5.0/chart.min.js"
            integrity="sha512-asxKqQghC1oBShyhiBwA+YgotaSYKxGP1rcSYTDrB0U6DxwlJjU59B67U8+5/++uFjcuVM8Hh5cokLjZlhm3Vg=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection

@push('page_scripts')
    @vite('resources/js/chart-config.js')
@endpush
