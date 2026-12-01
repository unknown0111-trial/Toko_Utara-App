<?php

namespace Modules\Purchase\Http\Controllers;

use App\Services\StockMovementService;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\People\Entities\Supplier;
use Modules\Product\Entities\Product;
use Modules\Purchase\DataTables\PurchaseDataTable;
use Modules\Purchase\Entities\Purchase;
use Modules\Purchase\Entities\PurchaseDetail;
use Modules\Purchase\Entities\PurchasePayment;
use Modules\Purchase\Http\Requests\StorePurchaseRequest;
use Modules\Purchase\Http\Requests\UpdatePurchaseRequest;

class PurchaseController extends Controller
{
    public function index(PurchaseDataTable $dataTable) {
        abort_if(Gate::denies('access_purchases'), 403);

        return $dataTable->render('purchase::index');
    }


    public function create() {
        abort_if(Gate::denies('create_purchases'), 403);

        Cart::instance('purchase')->destroy();

        return view('purchase::create');
    }


    public function store(StorePurchaseRequest $request) {
        $cart = Cart::instance('purchase');

        if ($cart->content()->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang pembelian tidak boleh kosong.',
            ]);
        }

        DB::transaction(function () use ($request, $cart) {
            [$paid, $due, $paymentStatus] = $this->paymentFigures($request);

            // Pembelian baru selalu Pending. Stok hanya bertambah lewat complete().
            $purchase = Purchase::create([
                'date' => $request->date,
                'supplier_id' => $request->supplier_id,
                'supplier_name' => Supplier::findOrFail($request->supplier_id)->supplier_name,
                'tax_percentage' => $request->tax_percentage,
                'discount_percentage' => $request->discount_percentage,
                'shipping_amount' => $request->shipping_amount * 100,
                'paid_amount' => $paid * 100,
                'total_amount' => $request->total_amount * 100,
                'due_amount' => $due * 100,
                'status' => 'Pending',
                'payment_status' => $paymentStatus,
                'payment_method' => $request->payment_method,
                'note' => $request->note,
                'tax_amount' => $cart->tax() * 100,
                'discount_amount' => $cart->discount() * 100,
                'created_by' => auth()->id(),
            ]);

            foreach ($cart->content() as $cart_item) {
                PurchaseDetail::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $cart_item->id,
                    'product_name' => $cart_item->name,
                    'product_code' => $cart_item->options->code,
                    'quantity' => (int) $cart_item->qty,
                    'price' => $cart_item->price * 100,
                    'unit_price' => $cart_item->options->unit_price * 100,
                    'sub_total' => $cart_item->options->sub_total * 100,
                    'product_discount_amount' => $cart_item->options->product_discount * 100,
                    'product_discount_type' => $cart_item->options->product_discount_type,
                    'product_tax_amount' => $cart_item->options->product_tax * 100,
                ]);
            }

            if ($paid > 0) {
                PurchasePayment::create([
                    'date' => $request->date,
                    'reference' => 'INV/' . $purchase->reference,
                    'amount' => $paid,
                    'purchase_id' => $purchase->id,
                    'payment_method' => $request->payment_method,
                ]);
            }
        });

        $cart->destroy();

        toast('Pembelian berhasil diajukan (Pending).', 'success');

        return redirect()->route('purchases.index');
    }


    public function show(Purchase $purchase) {
        abort_if(Gate::denies('show_purchases'), 403);

        $supplier = Supplier::findOrFail($purchase->supplier_id);

        return view('purchase::show', compact('purchase', 'supplier'));
    }


    public function edit(Purchase $purchase) {
        abort_if(Gate::denies('edit_purchases'), 403);

        if ($purchase->status !== 'Pending') {
            toast('Hanya pembelian berstatus Pending yang dapat diedit.', 'error');

            return redirect()->route('purchases.index');
        }

        $purchase_details = $purchase->purchaseDetails;

        Cart::instance('purchase')->destroy();

        $cart = Cart::instance('purchase');

        foreach ($purchase_details as $purchase_detail) {
            $cart->add([
                'id'      => $purchase_detail->product_id,
                'name'    => $purchase_detail->product_name,
                'qty'     => $purchase_detail->quantity,
                'price'   => $purchase_detail->price,
                'weight'  => 1,
                'options' => [
                    'product_discount' => $purchase_detail->product_discount_amount,
                    'product_discount_type' => $purchase_detail->product_discount_type,
                    'sub_total'   => $purchase_detail->sub_total,
                    'code'        => $purchase_detail->product_code,
                    'stock'       => Product::findOrFail($purchase_detail->product_id)->product_quantity,
                    'product_tax' => $purchase_detail->product_tax_amount,
                    'unit_price'  => $purchase_detail->unit_price
                ]
            ]);
        }

        return view('purchase::edit', compact('purchase'));
    }


    public function update(UpdatePurchaseRequest $request, Purchase $purchase) {
        $cart = Cart::instance('purchase');
        $cartItems = $cart->content();

        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang pembelian tidak boleh kosong.',
            ]);
        }

        DB::transaction(function () use ($request, $purchase, $cart, $cartItems) {
            $locked = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($locked->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'purchase' => 'Hanya pembelian berstatus Pending yang dapat diedit.',
                ]);
            }

            if ($locked->purchasePayments()->exists()) {
                throw ValidationException::withMessages([
                    'purchase' => 'Pembelian yang sudah memiliki pembayaran tidak dapat diedit. Jaga riwayat pembayaran tetap utuh.',
                ]);
            }

            [$paid, $due, $paymentStatus] = $this->paymentFigures($request);

            $locked->purchaseDetails()->delete();

            $locked->update([
                'date' => $request->date,
                'supplier_id' => $request->supplier_id,
                'supplier_name' => Supplier::findOrFail($request->supplier_id)->supplier_name,
                'tax_percentage' => $request->tax_percentage,
                'discount_percentage' => $request->discount_percentage,
                'shipping_amount' => round($request->shipping_amount * 100),
                'paid_amount' => round($paid * 100),
                'total_amount' => round($request->total_amount * 100),
                'due_amount' => round($due * 100),
                'status' => 'Pending',
                'payment_status' => $paymentStatus,
                'payment_method' => $request->payment_method,
                'note' => $request->note,
                'tax_amount' => $cart->tax() * 100,
                'discount_amount' => $cart->discount() * 100,
            ]);

            foreach ($cartItems as $item) {
                $product = Product::findOrFail($item->id);
                $quantity = filter_var($item->qty, FILTER_VALIDATE_INT);

                if (!$quantity || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'cart' => 'Jumlah produk pembelian tidak valid.',
                    ]);
                }

                PurchaseDetail::create([
                    'purchase_id' => $locked->id,
                    'product_id' => $product->id,
                    'product_name' => $product->product_name,
                    'product_code' => $product->product_code,
                    'quantity' => $quantity,
                    'price' => $item->price * 100,
                    'unit_price' => $item->options->unit_price * 100,
                    'sub_total' => $item->options->sub_total * 100,
                    'product_discount_amount' => $item->options->product_discount * 100,
                    'product_discount_type' => $item->options->product_discount_type,
                    'product_tax_amount' => $item->options->product_tax * 100,
                ]);
            }

            // Perbaikan: pembayaran awal selalu punya baris riwayat pembayaran.
            if ($paid > 0) {
                PurchasePayment::create([
                    'date' => $request->date,
                    'reference' => 'INV/' . $locked->reference,
                    'amount' => $paid,
                    'purchase_id' => $locked->id,
                    'payment_method' => $request->payment_method,
                ]);
            }
        });

        $cart->destroy();

        toast('Pembelian berhasil diperbarui.', 'success');

        return redirect()->route('purchases.index');
    }


    public function approve(Purchase $purchase) {
        abort_if(Gate::denies('approve_purchases'), 403);

        DB::transaction(function () use ($purchase) {
            $locked = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($locked->status !== 'Pending') {
                throw ValidationException::withMessages([
                    'purchase' => 'Hanya pembelian berstatus Pending yang dapat disetujui.',
                ]);
            }

            $locked->forceFill([
                'status' => 'Approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ])->save();
        });

        toast('Pembelian disetujui (Approved). Stok belum bertambah sampai barang diterima.', 'success');

        return redirect()->route('purchases.index');
    }


    public function complete(Purchase $purchase) {
        abort_if(Gate::denies('complete_purchases'), 403);

        DB::transaction(function () use ($purchase) {
            $locked = Purchase::lockForUpdate()->findOrFail($purchase->id);

            // Idempoten: stok hanya bertambah dari status Approved dan sekali saja.
            if ($locked->status !== 'Approved' || $locked->completed_at !== null) {
                throw ValidationException::withMessages([
                    'purchase' => 'Hanya pembelian berstatus Approved yang dapat dikonfirmasi diterima.',
                ]);
            }

            foreach ($this->quantitiesByProduct($locked) as $productId => $quantity) {
                if (!Product::whereKey($productId)->exists()) {
                    continue;
                }

                app(StockMovementService::class)->record(
                    productId: (int) $productId,
                    quantity: (int) $quantity,
                    direction: 'IN',
                    movementType: 'purchase',
                    referenceType: Purchase::class,
                    referenceId: $locked->id,
                    note: 'Penerimaan pembelian ' . $locked->reference
                );
            }

            $locked->forceFill([
                'status' => 'Completed',
                'completed_by' => auth()->id(),
                'completed_at' => now(),
            ])->save();
        });

        toast('Penerimaan barang dikonfirmasi. Stok bertambah.', 'success');

        return redirect()->route('purchases.index');
    }


    public function void(Request $request, Purchase $purchase) {
        abort_if(Gate::denies('void_purchases'), 403);

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($purchase, $data) {
            $locked = Purchase::lockForUpdate()->findOrFail($purchase->id);

            if ($locked->status === 'Cancelled') {
                throw ValidationException::withMessages([
                    'purchase' => 'Pembelian ini sudah dibatalkan.',
                ]);
            }

            // Stok hanya pernah bertambah jika pembelian sudah Completed.
            if ($locked->status === 'Completed') {
                $needed = $this->quantitiesByProduct($locked);

                // Pemeriksaan stok dulu: jika sebagian barang sudah terjual, pembatalan ditolak.
                foreach ($needed as $productId => $quantity) {
                    $product = Product::whereKey($productId)->lockForUpdate()->first();

                    if ($product && $product->product_quantity < $quantity) {
                        throw ValidationException::withMessages([
                            'purchase' => 'Pembelian tidak dapat dibatalkan: stok "' . $product->product_name
                                . '" (' . $product->product_quantity . ') lebih kecil dari jumlah yang diterima ('
                                . $quantity . '). Sebagian barang sudah terjual; lakukan koreksi lewat Adjustment.',
                        ]);
                    }
                }

                foreach ($needed as $productId => $quantity) {
                    if (!Product::whereKey($productId)->exists()) {
                        continue;
                    }

                    app(StockMovementService::class)->record(
                        productId: (int) $productId,
                        quantity: (int) $quantity,
                        direction: 'OUT',
                        movementType: 'purchase_void',
                        referenceType: Purchase::class,
                        referenceId: $locked->id,
                        note: 'Void pembelian ' . $locked->reference
                    );
                }
            }

            $hadPayments = $locked->purchasePayments()->exists();

            $locked->purchasePayments()->update(['status' => 'Void']);

            $locked->forceFill([
                'status' => 'Cancelled',
                'due_amount' => 0,
                'payment_status' => $hadPayments ? 'Void' : $locked->payment_status,
                'cancel_reason' => $data['cancel_reason'],
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
            ])->save();
        });

        toast('Pembelian berhasil di-Void.', 'success');

        return redirect()->route('purchases.index');
    }


    public function destroy(Purchase $purchase) {
        abort_if(Gate::denies('delete_purchases'), 403);

        if ($purchase->status !== 'Pending' || $purchase->purchasePayments()->exists()) {
            throw ValidationException::withMessages([
                'purchase' => 'Hanya pembelian Pending tanpa pembayaran yang dapat dihapus. Gunakan Void untuk membatalkan.',
            ]);
        }

        DB::transaction(function () use ($purchase) {
            $purchase->delete();
        });

        toast('Pembelian dihapus.', 'warning');

        return redirect()->route('purchases.index');
    }


    /**
     * Pembayaran ke supplier hanya boleh dicatat pengguna yang berizin
     * access_purchase_payments; selain itu pembelian dimulai tanpa pembayaran.
     */
    private function paymentFigures(Request $request): array {
        $total = (float) $request->total_amount;
        $paid = Gate::allows('access_purchase_payments') ? (float) $request->paid_amount : 0.0;
        $due = $total - $paid;

        $status = $due <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');

        return [$paid, $due, $status];
    }

    /**
     * Total kuantitas per produk, terurut menurut ID agar urutan penguncian baris konsisten.
     */
    private function quantitiesByProduct(Purchase $purchase): array {
        $totals = [];

        foreach ($purchase->purchaseDetails as $detail) {
            if (!$detail->product_id) {
                continue;
            }

            $totals[$detail->product_id] = ($totals[$detail->product_id] ?? 0) + (int) $detail->quantity;
        }

        ksort($totals);

        return $totals;
    }
}
