@extends('layouts.app')

@section('title', 'Detail Permohonan Produk')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('product-requests.index') }}">Permohonan Produk</a></li>
        <li class="breadcrumb-item active">Detail</li>
    </ol>
@endsection

@section('content')
    <div class="container-fluid mb-4">
        <div class="row">
            <div class="col-12">
                @include('utils.alerts')
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th style="width: 20%">Referensi</th>
                                    <td style="width: 30%">{{ $productRequest->reference }}</td>
                                    <th style="width: 20%">Status</th>
                                    <td style="width: 30%">@include('productrequest::partials.status', ['data' => $productRequest])</td>
                                </tr>
                                <tr>
                                    <th>Tanggal</th>
                                    <td>{{ $productRequest->request_date->format('d M Y') }}</td>
                                    <th>Dicatat oleh</th>
                                    <td>{{ optional($productRequest->recorder)->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Pemohon</th>
                                    <td>{{ $productRequest->requester_name }}</td>
                                    <th>Kontak</th>
                                    <td>{{ $productRequest->requester_contact ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Produk Diminta</th>
                                    <td>{{ $productRequest->requested_product_name }}</td>
                                    <th>Varian / Ukuran / Merek</th>
                                    <td>{{ $productRequest->requested_variant ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Jumlah</th>
                                    <td>{{ $productRequest->requested_quantity }}</td>
                                    <th>Kategori</th>
                                    <td>{{ optional($productRequest->category)->category_name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Produk di Katalog</th>
                                    <td colspan="3">{{ optional($productRequest->product)->product_name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Catatan</th>
                                    <td colspan="3">{{ $productRequest->notes ?: '-' }}</td>
                                </tr>
                                @if($productRequest->reviewed_at)
                                    <tr>
                                        <th>Ditinjau oleh</th>
                                        <td>{{ optional($productRequest->reviewer)->name ?? '-' }}</td>
                                        <th>Waktu Peninjauan</th>
                                        <td>{{ $productRequest->reviewed_at->format('d M Y H:i') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Catatan Keputusan</th>
                                        <td colspan="3">{{ $productRequest->review_note ?: '-' }}</td>
                                    </tr>
                                @endif
                                @if($productRequest->fulfilled_at)
                                    <tr>
                                        <th>Dipenuhi oleh</th>
                                        <td>{{ optional($productRequest->fulfiller)->name ?? '-' }}</td>
                                        <th>Waktu Pemenuhan</th>
                                        <td>{{ $productRequest->fulfilled_at->format('d M Y H:i') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Catatan Pemenuhan</th>
                                        <td colspan="3">{{ $productRequest->fulfillment_note ?: '-' }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>

                @can('review_product_requests')
                    @if($productRequest->status === 'Pending')
                        <div class="card">
                            <div class="card-header">Tinjau Permohonan</div>
                            <div class="card-body">
                                <form action="{{ route('product-requests.review', $productRequest) }}" method="POST">
                                    @csrf
                                    <div class="form-group">
                                        <label for="review_note">Catatan keputusan (wajib jika ditolak)</label>
                                        <textarea name="review_note" id="review_note" rows="3" class="form-control" maxlength="1000">{{ old('review_note') }}</textarea>
                                    </div>
                                    <button type="submit" name="decision" value="Approved" class="btn btn-success">Setujui</button>
                                    <button type="submit" name="decision" value="Rejected" class="btn btn-danger">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endcan

                @can('fulfill_product_requests')
                    @if($productRequest->status === 'Approved')
                        <div class="card">
                            <div class="card-header">Catat Pemenuhan</div>
                            <div class="card-body">
                                <form action="{{ route('product-requests.fulfill', $productRequest) }}" method="POST">
                                    @csrf
                                    <div class="form-group">
                                        <label for="fulfillment_note">Catatan pemenuhan</label>
                                        <textarea name="fulfillment_note" id="fulfillment_note" rows="3" class="form-control" maxlength="1000">{{ old('fulfillment_note') }}</textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Tandai Sudah Dipenuhi</button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endcan
            </div>
        </div>
    </div>
@endsection
