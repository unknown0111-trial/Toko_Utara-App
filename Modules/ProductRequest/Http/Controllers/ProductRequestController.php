<?php

namespace Modules\ProductRequest\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Product\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\ProductRequest\DataTables\ProductRequestsDataTable;
use Modules\ProductRequest\Entities\ProductRequest;

class ProductRequestController extends Controller
{
    public function index(ProductRequestsDataTable $dataTable)
    {
        abort_if(Gate::denies('access_product_requests'), 403);

        return $dataTable->render('productrequest::index');
    }

    public function create()
    {
        abort_if(Gate::denies('create_product_requests'), 403);

        return view('productrequest::create', [
            'categories' => Category::orderBy('category_name')->get(),
            'products' => Product::orderBy('product_name')->get(['id', 'product_name', 'product_code']),
        ]);
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('create_product_requests'), 403);

        $data = $request->validate([
            'request_date' => ['required', 'date'],
            'requester_name' => ['required', 'string', 'max:255'],
            'requester_contact' => ['nullable', 'string', 'max:100'],
            'requested_product_name' => ['required', 'string', 'max:255'],
            'requested_variant' => ['nullable', 'string', 'max:255'],
            'requested_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $productRequest = DB::transaction(function () use ($data) {
            $productRequest = new ProductRequest($data);

            // Referensi sementara yang pasti unik, lalu diganti kode berbasis ID
            // agar tidak ada risiko nomor ganda pada pencatatan bersamaan.
            $productRequest->forceFill([
                'reference' => 'TMP-' . Str::uuid(),
                'status' => ProductRequest::STATUS_PENDING,
                'recorded_by' => auth()->id(),
            ])->save();

            $productRequest->forceFill([
                'reference' => 'REQ-' . str_pad((string) $productRequest->id, 5, '0', STR_PAD_LEFT),
            ])->save();

            return $productRequest;
        });

        toast('Permohonan produk berhasil dicatat.', 'success');

        return redirect()->route('product-requests.show', $productRequest);
    }

    public function show(ProductRequest $productRequest)
    {
        abort_if(Gate::denies('show_product_requests'), 403);

        $productRequest->load(['category', 'product', 'recorder', 'reviewer', 'fulfiller']);

        return view('productrequest::show', compact('productRequest'));
    }

    public function review(Request $request, ProductRequest $productRequest)
    {
        abort_if(Gate::denies('review_product_requests'), 403);

        $data = $request->validate([
            'decision' => ['required', Rule::in([
                ProductRequest::STATUS_APPROVED,
                ProductRequest::STATUS_REJECTED,
            ])],
            'review_note' => ['nullable', 'string', 'max:1000', 'required_if:decision,' . ProductRequest::STATUS_REJECTED],
        ], [
            'review_note.required_if' => 'Catatan wajib diisi saat menolak permohonan.',
        ]);

        DB::transaction(function () use ($productRequest, $data) {
            $locked = ProductRequest::lockForUpdate()->findOrFail($productRequest->id);

            if ($locked->status !== ProductRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permohonan berstatus Pending yang dapat ditinjau.',
                ]);
            }

            $locked->forceFill([
                'status' => $data['decision'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ])->save();
        });

        toast('Keputusan permohonan tersimpan.', 'success');

        return redirect()->route('product-requests.show', $productRequest);
    }

    public function fulfill(Request $request, ProductRequest $productRequest)
    {
        abort_if(Gate::denies('fulfill_product_requests'), 403);

        $data = $request->validate([
            'fulfillment_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($productRequest, $data) {
            $locked = ProductRequest::lockForUpdate()->findOrFail($productRequest->id);

            if ($locked->status !== ProductRequest::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permohonan berstatus Approved yang dapat ditandai Fulfilled.',
                ]);
            }

            $locked->forceFill([
                'status' => ProductRequest::STATUS_FULFILLED,
                'fulfilled_by' => auth()->id(),
                'fulfilled_at' => now(),
                'fulfillment_note' => $data['fulfillment_note'] ?? null,
            ])->save();
        });

        toast('Permohonan ditandai sudah dipenuhi.', 'success');

        return redirect()->route('product-requests.show', $productRequest);
    }
}
