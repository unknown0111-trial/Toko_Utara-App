@extends('layouts.app')

@section('title', 'Laporan Stok')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item active">Laporan Stok</li>
    </ol>
@endsection

@section('content')
    <style>
        @media print {
            .no-print, .c-sidebar, .c-header, .c-footer, .breadcrumb { display: none !important; }
            .c-wrapper { margin-left: 0 !important; }
        }
    </style>
    <div class="container-fluid">
        @include('utils.alerts')

        <div class="card no-print">
            <div class="card-body">
                <form action="{{ route('stock-report.index') }}" method="GET">
                    <div class="form-row">
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label>Kategori</label>
                                <select name="category_id" class="form-control">
                                    <option value="">Semua kategori</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ (string) $filters['category_id'] === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label>Status Stok</label>
                                <select name="stock_status" class="form-control">
                                    <option value="">Semua</option>
                                    <option value="out" {{ $filters['stock_status'] === 'out' ? 'selected' : '' }}>Habis</option>
                                    <option value="low" {{ $filters['stock_status'] === 'low' ? 'selected' : '' }}>Menipis</option>
                                    <option value="ok" {{ $filters['stock_status'] === 'ok' ? 'selected' : '' }}>Aman</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-2">
                            <div class="form-group">
                                <label>Mutasi dari</label>
                                <input type="date" name="start_date" class="form-control" value="{{ $filters['start_date'] }}">
                            </div>
                        </div>
                        <div class="col-lg-2">
                            <div class="form-group">
                                <label>Sampai</label>
                                <input type="date" name="end_date" class="form-control" value="{{ $filters['end_date'] }}">
                            </div>
                        </div>
                        <div class="col-lg-2 d-flex align-items-end">
                            <div class="form-group w-100">
                                <button type="submit" class="btn btn-primary">Tampilkan</button>
                                <button type="button" class="btn btn-secondary" onclick="window.print()">Cetak</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Jumlah Produk</div><h4>{{ $summary['total'] }}</h4></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Stok Habis</div><h4 class="text-danger">{{ $summary['out'] }}</h4></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Stok Menipis</div><h4 class="text-warning">{{ $summary['low'] }}</h4></div></div></div>
            <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Nilai Persediaan (harga beli)</div><h4>{{ format_currency($summary['value']) }}</h4></div></div></div>
        </div>

        <div class="card">
            <div class="card-header">Posisi Stok Saat Ini</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th class="text-center">Stok</th>
                                <th class="text-center">Batas Minimum</th>
                                <th class="text-center">Status</th>
                                <th class="text-right">Nilai (harga beli)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                <tr>
                                    <td>{{ $product->product_code }}</td>
                                    <td>{{ $product->product_name }}</td>
                                    <td>{{ optional($product->category)->category_name }}</td>
                                    <td class="text-center">{{ $product->product_quantity }} {{ $product->product_unit }}</td>
                                    <td class="text-center">{{ $product->product_stock_alert }}</td>
                                    <td class="text-center">
                                        @if($product->product_quantity <= 0)
                                            <span class="badge badge-danger">Habis</span>
                                        @elseif($product->product_quantity <= $product->product_stock_alert)
                                            <span class="badge badge-warning">Menipis</span>
                                        @else
                                            <span class="badge badge-success">Aman</span>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ format_currency($product->product_cost * max($product->product_quantity, 0)) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Mutasi Stok {{ \Carbon\Carbon::parse($filters['start_date'])->format('d M Y') }} - {{ \Carbon\Carbon::parse($filters['end_date'])->format('d M Y') }}</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-center">Masuk</th>
                                <th class="text-center">Keluar</th>
                                <th class="text-center">Selisih</th>
                                <th class="text-center">Jumlah Transaksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $movement)
                                <tr>
                                    <td>{{ $movement->product_name }}</td>
                                    <td class="text-center">{{ $movement->qty_in }}</td>
                                    <td class="text-center">{{ $movement->qty_out }}</td>
                                    <td class="text-center">{{ $movement->qty_in - $movement->qty_out }}</td>
                                    <td class="text-center">{{ $movement->total_movements }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Tidak ada mutasi pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
