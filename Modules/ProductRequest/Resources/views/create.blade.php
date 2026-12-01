@extends('layouts.app')

@section('title', 'Catat Permohonan Produk')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('product-requests.index') }}">Permohonan Produk</a></li>
        <li class="breadcrumb-item active">Catat</li>
    </ol>
@endsection

@section('content')
    <div class="container-fluid mb-4">
        <div class="row">
            <div class="col-lg-12">
                @include('utils.alerts')
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('product-requests.store') }}" method="POST">
                            @csrf

                            <div class="form-row">
                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label for="request_date">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="request_date" id="request_date" required value="{{ old('request_date', now()->format('Y-m-d')) }}">
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label for="requester_name">Nama Pemohon <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="requester_name" id="requester_name" required maxlength="255" value="{{ old('requester_name') }}">
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label for="requester_contact">Kontak Pemohon</label>
                                        <input type="text" class="form-control" name="requester_contact" id="requester_contact" maxlength="100" value="{{ old('requester_contact') }}">
                                    </div>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label for="requested_product_name">Nama Produk yang Diminta <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="requested_product_name" id="requested_product_name" required maxlength="255" value="{{ old('requested_product_name') }}">
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label for="requested_variant">Varian / Ukuran / Merek</label>
                                        <input type="text" class="form-control" name="requested_variant" id="requested_variant" maxlength="255" value="{{ old('requested_variant') }}">
                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="form-group">
                                        <label for="requested_quantity">Jumlah <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="requested_quantity" id="requested_quantity" required min="1" max="100000" value="{{ old('requested_quantity', 1) }}">
                                    </div>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label for="category_id">Kategori (opsional)</label>
                                        <select class="form-control" name="category_id" id="category_id">
                                            <option value="">-</option>
                                            @foreach($categories as $category)
                                                <option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
                                                    {{ $category->category_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label for="product_id">Produk yang sudah ada di katalog (opsional)</label>
                                        <select class="form-control" name="product_id" id="product_id">
                                            <option value="">-</option>
                                            @foreach($products as $product)
                                                <option value="{{ $product->id }}" {{ (string) old('product_id') === (string) $product->id ? 'selected' : '' }}>
                                                    {{ $product->product_name }}{{ $product->product_code ? ' (' . $product->product_code . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="notes">Catatan</label>
                                <textarea name="notes" id="notes" rows="4" class="form-control" maxlength="2000">{{ old('notes') }}</textarea>
                            </div>

                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">Simpan Permohonan <i class="bi bi-check"></i></button>
                                <a href="{{ route('product-requests.index') }}" class="btn btn-secondary">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
