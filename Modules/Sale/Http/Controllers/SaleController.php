<?php

namespace Modules\Sale\Http\Controllers;

use Modules\Sale\DataTables\SalesDataTable;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\People\Entities\Customer;
use Modules\Product\Entities\Product;
use Modules\Sale\Entities\Sale;
use Modules\Sale\Entities\SaleDetails;
use Modules\Sale\Entities\SalePayment;
use Modules\Sale\Http\Requests\StoreSaleRequest;
use Modules\Sale\Http\Requests\UpdateSaleRequest;
use App\Services\StockMovementService;
use Illuminate\Validation\ValidationException;





class SaleController extends Controller
{

    public function index(SalesDataTable $dataTable) {
        abort_if(Gate::denies('access_sales'), 403);

        return $dataTable->render('sale::index');
    }


    public function create() {
        abort_if(Gate::denies('create_sales'), 403);

        Cart::instance('sale')->destroy();

        return view('sale::create');
    }


    public function store(StoreSaleRequest $request) {
        DB::transaction(function () use ($request) {
            $due_amount = $request->total_amount - $request->paid_amount;

            if ($due_amount == $request->total_amount) {
                $payment_status = 'Unpaid';
            } elseif ($due_amount > 0) {
                $payment_status = 'Partial';
            } else {
                $payment_status = 'Paid';
            }

            $sale = Sale::create([
                'date' => $request->date,
                'customer_id' => $request->customer_id,
                'customer_name' => Customer::findOrFail($request->customer_id)->customer_name,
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
                'tax_amount' => Cart::instance('sale')->tax() * 100,
                'discount_amount' => Cart::instance('sale')->discount() * 100,
            ]);

            foreach (Cart::instance('sale')->content() as $cart_item) {
                SaleDetails::create([
                    'sale_id' => $sale->id,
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

                if (in_array($request->status, ['Shipped', 'Completed'], true)) {
        app(StockMovementService::class)->record(
        productId: (int) $cart_item->id,
        quantity: (int) $cart_item->qty,
        direction: 'OUT',
        movementType: 'sale',
        referenceType: Sale::class,
        referenceId: $sale->id,
        note: 'Penjualan ' . $sale->reference
    );
}
            }

            Cart::instance('sale')->destroy();

            if ($sale->paid_amount > 0) {
                SalePayment::create([
                    'date' => $request->date,
                    'reference' => 'INV/'.$sale->reference,
                    'amount' => $sale->paid_amount,
                    'sale_id' => $sale->id,
                    'payment_method' => $request->payment_method
                ]);
            }
        });

        toast('Sale Created!', 'success');

        return redirect()->route('sales.index');
    }


    public function void(\Illuminate\Http\Request $request, Sale $sale) {
        abort_if(Gate::denies('void_sales'), 403);

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($sale, $data) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($sale->status === 'Cancelled') {
                throw ValidationException::withMessages([
                    'sale' => 'Penjualan ini sudah dibatalkan.',
                ]);
            }

            // Stok hanya berkurang untuk status Shipped/Completed, jadi hanya itu yang dikembalikan.
            if (in_array($sale->status, ['Shipped', 'Completed'], true)) {
                foreach ($sale->saleDetails as $detail) {
                    if (!$detail->product_id || !Product::whereKey($detail->product_id)->exists()) {
                        continue;
                    }

                    app(StockMovementService::class)->record(
                        productId: (int) $detail->product_id,
                        quantity: (int) $detail->quantity,
                        direction: 'IN',
                        movementType: 'sale_void',
                        referenceType: Sale::class,
                        referenceId: $sale->id,
                        note: 'Void penjualan ' . $sale->reference
                    );
                }
            }

            $sale->salePayments()->update(['status' => 'Void']);

            $sale->forceFill([
                'status' => 'Cancelled',
                'due_amount' => 0,
                'cancel_reason' => $data['cancel_reason'],
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
            ])->save();
        });

        toast('Penjualan berhasil di-Void.', 'success');

        return redirect()->route('sales.index');
    }


    public function show(Sale $sale) {
        abort_if(Gate::denies('show_sales'), 403);

        $customer = Customer::findOrFail($sale->customer_id);

        return view('sale::show', compact('sale', 'customer'));
    }


    public function edit(Sale $sale) {
        abort_if(Gate::denies('edit_sales'), 403);

        $sale_details = $sale->saleDetails;

        Cart::instance('sale')->destroy();

        $cart = Cart::instance('sale');

        foreach ($sale_details as $sale_detail) {
            $cart->add([
                'id'      => $sale_detail->product_id,
                'name'    => $sale_detail->product_name,
                'qty'     => $sale_detail->quantity,
                'price'   => $sale_detail->price,
                'weight'  => 1,
                'options' => [
                    'product_discount' => $sale_detail->product_discount_amount,
                    'product_discount_type' => $sale_detail->product_discount_type,
                    'sub_total'   => $sale_detail->sub_total,
                    'code'        => $sale_detail->product_code,
                    'stock'       => Product::findOrFail($sale_detail->product_id)->product_quantity,
                    'product_tax' => $sale_detail->product_tax_amount,
                    'unit_price'  => $sale_detail->unit_price
                ]
            ]);
        }

        return view('sale::edit', compact('sale'));
    }


    
public function update(UpdateSaleRequest $request, Sale $sale)
{
    if ($sale->status === 'Cancelled') {
        throw ValidationException::withMessages([
            'sale' => 'Penjualan yang sudah di-Void tidak dapat diedit.',
        ]);
    }

    return $this->performUpdate($request, $sale);
}

private function performUpdate(UpdateSaleRequest $request, Sale $sale)
{
    abort_if(Gate::denies('edit_sales'), 403);

    if (in_array($sale->status, ['Shipped', 'Completed'], true)) {
        throw ValidationException::withMessages([
            'sale' => 'Penjualan yang sudah memengaruhi stok tidak dapat diedit.',
        ]);
    }

    $cart = Cart::instance('sale');
    $cartItems = $cart->content();

    if ($cartItems->isEmpty()) {
        throw ValidationException::withMessages([
            'cart' => 'Keranjang penjualan tidak boleh kosong.',
        ]);
    }

    if ($sale->salePayments()->exists()) {
        throw ValidationException::withMessages([
            'sale' => 'Penjualan yang sudah memiliki pembayaran tidak dapat diedit. Jaga riwayat pembayaran tetap utuh.',
        ]);
    }

    DB::transaction(function () use ($request, $sale, $cartItems) {
        $dueAmount = (float) $request->total_amount - (float) $request->paid_amount;

        if ($dueAmount < 0) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Pembayaran tidak boleh melebihi total penjualan.',
            ]);
        }

        $paymentStatus = $dueAmount <= 0
            ? 'Paid'
            : ((float) $request->paid_amount > 0 ? 'Partial' : 'Unpaid');

        $sale->saleDetails()->delete();

        $sale->update([
            'date' => $request->date,
            'customer_id' => $request->customer_id,
            'customer_name' => Customer::findOrFail($request->customer_id)->customer_name,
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
            'tax_amount' => Cart::instance('sale')->tax() * 100,
            'discount_amount' => Cart::instance('sale')->discount() * 100,
        ]);

        foreach ($cartItems as $item) {
            $product = Product::findOrFail($item->id);
            $quantity = filter_var($item->qty, FILTER_VALIDATE_INT);

            if (!$quantity || $quantity < 1) {
                throw ValidationException::withMessages([
                    'cart' => 'Jumlah produk penjualan tidak valid.',
                ]);
            }

            SaleDetails::create([
                'sale_id' => $sale->id,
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

            if (in_array($request->status, ['Shipped', 'Completed'], true)) {
                app(StockMovementService::class)->record(
                    productId: $product->id,
                    quantity: $quantity,
                    direction: 'OUT',
                    movementType: 'sale',
                    referenceType: Sale::class,
                    referenceId: $sale->id,
                    note: 'Penjualan ' . $sale->reference
                );
            }
        }
    });

    $cart->destroy();

    toast('Sale Updated!', 'success');

    return redirect()->route('sales.index');
}



    public function destroy(Sale $sale) {
    abort_if(Gate::denies('delete_sales'), 403);

    if ($sale->status !== 'Pending' || $sale->salePayments()->exists()) {
        throw ValidationException::withMessages([
            'sale' => 'Hanya penjualan Pending tanpa pembayaran yang dapat dihapus. Gunakan Void untuk membatalkan transaksi.',
        ]);
    }

    if (in_array($sale->status, ['Shipped', 'Completed'], true)) {
    throw ValidationException::withMessages([
        'sale' => 'Penjualan yang sudah memengaruhi stok tidak dapat dihapus.',
    ]);
}

    if (in_array($sale->status, ['Shipped', 'Completed'], true)) {
        return back()->withErrors([
            'transaction' => 'Penjualan yang sudah memengaruhi stok tidak boleh dihapus langsung. Gunakan proses pembatalan.',
        ]);
    }

    DB::transaction(function () use ($sale) {
        $sale->delete();
    });

    toast('Sale Deleted!', 'warning');

    return redirect()->route('sales.index');
    }
}
