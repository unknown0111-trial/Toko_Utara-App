<?php

namespace Modules\Purchase\Http\Controllers;

use Modules\Purchase\DataTables\PurchaseDataTable;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\People\Entities\Supplier;
use Modules\Product\Entities\Product;
use Modules\Purchase\Entities\Purchase;
use Modules\Purchase\Entities\PurchaseDetail;
use Modules\Purchase\Entities\PurchasePayment;
use Modules\Purchase\Http\Requests\StorePurchaseRequest;
use Modules\Purchase\Http\Requests\UpdatePurchaseRequest;
use App\Services\StockMovementService;
use Illuminate\Validation\ValidationException;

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
        DB::transaction(function () use ($request) {
            $due_amount = $request->total_amount - $request->paid_amount;
            if ($due_amount == $request->total_amount) {
                $payment_status = 'Unpaid';
            } elseif ($due_amount > 0) {
                $payment_status = 'Partial';
            } else {
                $payment_status = 'Paid';
            }

            $purchase = Purchase::create([
                'date' => $request->date,
                'supplier_id' => $request->supplier_id,
                'supplier_name' => Supplier::findOrFail($request->supplier_id)->supplier_name,
                'tax_percentage' => $request->tax_percentage,
                'discount_percentage' => $request->discount_percentage,
                'shipping_amount' => $request->shipping_amount * 100,
                'paid_amount' => $request->paid_amount * 100,
                'total_amount' => $request->total_amount * 100,
                'due_amount' => $due_amount * 100,
                'status' => $request->status,
                'payment_status' => $payment_status,
                'payment_method' => $request->payment_method,
                'note' => $request->note,
                'tax_amount' => Cart::instance('purchase')->tax() * 100,
                'discount_amount' => Cart::instance('purchase')->discount() * 100,
            ]);

            foreach (Cart::instance('purchase')->content() as $cart_item) {
                PurchaseDetail::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $cart_item->id,
                    'product_name' => $cart_item->name,
                    'product_code' => $cart_item->options->code,
                    'quantity' => $cart_item->qty,
                    'price' => $cart_item->price * 100,
                    'unit_price' => $cart_item->options->unit_price * 100,
                    'sub_total' => $cart_item->options->sub_total * 100,
                    'product_discount_amount' => $cart_item->options->product_discount * 100,
                    'product_discount_type' => $cart_item->options->product_discount_type,
                    'product_tax_amount' => $cart_item->options->product_tax * 100,
                ]);

                if ($request->status == 'Completed') {
    app(StockMovementService::class)->record(
        productId: (int) $cart_item->id,
        quantity: (int) $cart_item->qty,
        direction: 'IN',
        movementType: 'purchase',
        referenceType: 'Purchase',
        referenceId: $purchase->id,
        note: 'Penerimaan pembelian'
    );
}
            }

            Cart::instance('purchase')->destroy();

            if ($purchase->paid_amount > 0) {
                PurchasePayment::create([
                    'date' => $request->date,
                    'reference' => 'INV/'.$purchase->reference,
                    'amount' => $purchase->paid_amount,
                    'purchase_id' => $purchase->id,
                    'payment_method' => $request->payment_method
                ]);
            }
        });

        toast('Purchase Created!', 'success');

        return redirect()->route('purchases.index');
    }


    public function show(Purchase $purchase) {
        abort_if(Gate::denies('show_purchases'), 403);

        $supplier = Supplier::findOrFail($purchase->supplier_id);

        return view('purchase::show', compact('purchase', 'supplier'));
    }


    public function edit(Purchase $purchase) {
        abort_if(Gate::denies('edit_purchases'), 403);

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


    
public function update(UpdatePurchaseRequest $request, Purchase $purchase)
{
    abort_if(Gate::denies('edit_purchases'), 403);

    if ($purchase->status === 'Completed') {
        throw ValidationException::withMessages([
            'purchase' => 'Pembelian selesai tidak dapat diedit. Buat transaksi koreksi baru.',
        ]);
    }

    $cart = Cart::instance('purchase');
    $cartItems = $cart->content();

    if ($cartItems->isEmpty()) {
        throw ValidationException::withMessages([
            'cart' => 'Keranjang pembelian tidak boleh kosong.',
        ]);
    }

    if ($purchase->purchasePayments()->exists()) {
        throw ValidationException::withMessages([
            'purchase' => 'Pembelian yang sudah memiliki pembayaran tidak dapat diedit. Jaga riwayat pembayaran tetap utuh.',
        ]);
    }

    DB::transaction(function () use ($request, $purchase, $cartItems) {
        $dueAmount = (float) $request->total_amount - (float) $request->paid_amount;

        if ($dueAmount < 0) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Jumlah pembayaran tidak boleh melebihi total pembelian.',
            ]);
        }

        $paymentStatus = $dueAmount <= 0
            ? 'Paid'
            : ((float) $request->paid_amount > 0 ? 'Partial' : 'Unpaid');

        $purchase->purchaseDetails()->delete();

        $purchase->update([
            'date' => $request->date,
            'supplier_id' => $request->supplier_id,
            'supplier_name' => Supplier::findOrFail($request->supplier_id)->supplier_name,
            'tax_percentage' => $request->tax_percentage,
            'discount_percentage' => $request->discount_percentage,
            'shipping_amount' => round($request->shipping_amount * 100),
            'paid_amount' => round($request->paid_amount * 100),
            'total_amount' => round($request->total_amount * 100),
            'due_amount' => round($dueAmount * 100),
            'status' => $request->status,
            'payment_status' => $paymentStatus,
            'payment_method' => $request->payment_method,
            'note' => $request->note,
            'tax_amount' => Cart::instance('purchase')->tax() * 100,
            'discount_amount' => Cart::instance('purchase')->discount() * 100,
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
                'purchase_id' => $purchase->id,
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

            if ($request->status === 'Completed') {
                app(StockMovementService::class)->record(
                    productId: $product->id,
                    quantity: $quantity,
                    direction: 'IN',
                    movementType: 'purchase',
                    referenceType: Purchase::class,
                    referenceId: $purchase->id,
                    note: 'Penerimaan pembelian ' . $purchase->reference
                );
            }
        }
    });

    $cart->destroy();

    toast('Purchase Updated!', 'success');

    return redirect()->route('purchases.index');
}



    public function destroy(Purchase $purchase) {
    abort_if(Gate::denies('delete_purchases'), 403);

    if ($purchase->status === 'Completed') {
    throw ValidationException::withMessages([
        'purchase' => 'Pembelian yang sudah selesai tidak dapat dihapus karena memengaruhi stok.'
    ]);
}

    if ($purchase->status === 'Completed') {
        return back()->withErrors([
            'transaction' => 'Pembelian yang sudah menambah stok tidak boleh dihapus langsung. Gunakan proses pembatalan.',
        ]);
    }

    DB::transaction(function () use ($purchase) {
        $purchase->delete();
    });

    toast('Purchase Deleted!', 'warning');

    return redirect()->route('purchases.index');
    }
}
