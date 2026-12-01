@extends('layouts.app')

@section('title', 'Laporan Permohonan Produk')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item active">Laporan Permohonan Produk</li>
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
                <form action="{{ route('product-request-report.index') }}" method="GET">
                    <div class="form-row">
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label>Dari tanggal</label>
                                <input type="date" name="start_date" class="form-control" value="{{ $filters['start_date'] }}">
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label>Sampai tanggal</label>
                                <input type="date" name="end_date" class="form-control" value="{{ $filters['end_date'] }}">
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="">Semua</option>
                                    @foreach(['Pending', 'Approved', 'Rejected', 'Fulfilled'] as $s)
                                        <option value="{{ $s }}" {{ $filters['status'] === $s ? 'selected' : '' }}>{{ $s }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-3 d-flex align-items-end">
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
            @foreach($counts as $label => $count)
                <div class="col-md-3">
                    <div class="card"><div class="card-body"><div class="text-muted">{{ $label }}</div><h4>{{ $count }}</h4></div></div>
                </div>
            @endforeach
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Referensi</th>
                                <th>Pemohon</th>
                                <th>Produk Diminta</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-center">Status</th>
                                <th>Dicatat oleh</th>
                                <th>Ditinjau oleh</th>
                                <th>Dipenuhi oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($requests as $item)
                                <tr>
                                    <td>{{ $item->request_date->format('d M Y') }}</td>
                                    <td>{{ $item->reference }}</td>
                                    <td>{{ $item->requester_name }}</td>
                                    <td>{{ $item->requested_product_name }}{{ $item->requested_variant ? ' (' . $item->requested_variant . ')' : '' }}</td>
                                    <td class="text-center">{{ $item->requested_quantity }}</td>
                                    <td class="text-center">@include('productrequest::partials.status', ['data' => $item])</td>
                                    <td>{{ optional($item->recorder)->name ?? '-' }}</td>
                                    <td>{{ optional($item->reviewer)->name ?? '-' }}</td>
                                    <td>{{ optional($item->fulfiller)->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted">Tidak ada permohonan pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
