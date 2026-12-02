<?php

namespace Modules\Sale\Http\Controllers;

use App\Services\SalePaymentCalculator;
use App\Services\StockMovementService;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\People\Entities\Customer;
use Modules\Product\Entities\Product;
use Modules\Sale\DataTables\SalesDataTable;
use Modules\Sale\Entities\Sale;
use Modules\Sale\Entities\SaleDetails;
use Modules\Sale\Entities\SalePayment;
use Modules\Sale\Http\Requests\StoreSaleRequest;
use Modules\Sale\Http\Requests\UpdateSaleRequest;

class SaleController extends Controller
{
    public function index(SalesDataTable $dataTable)
    {
        abort_if(Gate::denies('access_sales'), 403);

        return $dataTable->render('sale::index');
    }

    public function create()
    {
        abort_if(Gate::denies('create_sales'), 403);
        Cart::instance('sale')->destroy();

        return view('sale::create');
    }

    public function store(StoreSaleRequest $request, SalePaymentCalculator $paymentCalculator)
    {
        $cart = Cart::instance('sale');
        $cartItems = $cart->content();

        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang penjualan tidak boleh kosong.',
            ]);
        }

        $shippingAmount = round((float) $request->shipping_amount, 2);
        // Total berasal dari keranjang di server, bukan input total_amount dari browser.
        $totalAmount = round((float) $cart->total(2, '.', '') + $shippingAmount, 2);
        $payment = $paymentCalculator->calculate(
            $totalAmount,
            (float) $request->paid_amount,
            (string) $request->payment_method
        );

        $sale = DB::transaction(function () use (
            $request,
            $cart,
            $cartItems,
            $shippingAmount,
            $payment,
        ) {
            $customer = Customer::findOrFail($request->customer_id);

            if ($customer->isWalkIn() && $payment['due_cents'] > 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Pelanggan Umum wajib membayar lunas. Pilih pelanggan terdaftar untuk pembayaran sebagian.',
                ]);
            }

            $sale = Sale::create([
                'date' => $request->date,
                'customer_id' => $customer->id,
                'customer_name' => $customer->customer_name,
                'tax_percentage' => $request->tax_percentage,
                'discount_percentage' => $request->discount_percentage,
                'shipping_amount' => (int) round($shippingAmount * 100),
                'paid_amount' => $payment['paid_cents'],
                'change_amount' => $payment['change_cents'],
                'total_amount' => $payment['total_cents'],
                'due_amount' => $payment['due_cents'],
                'status' => $request->status,
                'payment_status' => $payment['payment_status'],
                'payment_method' => $request->payment_method,
                'note' => $request->note,
                'tax_amount' => (int) round((float) $cart->tax(2, '.', '') * 100),
                'discount_amount' => (int) round((float) $cart->discount(2, '.', '') * 100),
            ]);

            foreach ($cartItems as $cartItem) {
                $quantity = filter_var($cartItem->qty, FILTER_VALIDATE_INT);
                if (!$quantity || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'cart' => 'Jumlah produk penjualan tidak valid.',
                    ]);
                }

                $product = Product::findOrFail($cartItem->id);

                SaleDetails::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->product_name,
                    'product_code' => $product->product_code,
                    'quantity' => $quantity,
                    'price' => (int) round((float) $cartItem->price * 100),
                    'unit_price' => (int) round((float) $cartItem->options->unit_price * 100),
                    'sub_total' => (int) round((float) $cartItem->options->sub_total * 100),
                    'product_discount_amount' => (int) round((float) $cartItem->options->product_discount * 100),
                    'product_discount_type' => $cartItem->options->product_discount_type,
                    'product_tax_amount' => (int) round((float) $cartItem->options->product_tax * 100),
                ]);

                if (in_array($request->status, ['Shipped', 'Completed'], true)) {
                    app(StockMovementService::class)->record(
                        productId: (int) $product->id,
                        quantity: $quantity,
                        direction: 'OUT',
                        movementType: 'sale',
                        referenceType: Sale::class,
                        referenceId: $sale->id,
                        note: 'Penjualan ' . $sale->reference
                    );
                }
            }

            if ($payment['paid_cents'] > 0) {
                SalePayment::create([
                    'date' => $request->date,
                    'reference' => 'INV/' . $sale->reference,
                    'amount' => $payment['paid_amount'],
                    'sale_id' => $sale->id,
                    'payment_method' => $request->payment_method,
                ]);
            }

            return $sale;
        });

        $cart->destroy();
        toast('Sale Created!', 'success');

        return redirect()->route('sales.index');
    }

    public function void(\Illuminate\Http\Request $request, Sale $sale)
    {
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
                'payment_status' => 'Void',
                'due_amount' => 0,
                'cancel_reason' => $data['cancel_reason'],
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
            ])->save();
        });

        toast('Penjualan berhasil di-Void.', 'success');

        return redirect()->route('sales.index');
    }

    public function show(Sale $sale)
    {
        abort_if(Gate::denies('show_sales'), 403);
        $customer = Customer::findOrFail($sale->customer_id);

        return view('sale::show', compact('sale', 'customer'));
    }

    public function edit(Sale $sale)
    {
        abort_if(Gate::denies('edit_sales'), 403);
        $saleDetails = $sale->saleDetails;
        Cart::instance('sale')->destroy();
        $cart = Cart::instance('sale');

        foreach ($saleDetails as $saleDetail) {
            $product = Product::findOrFail($saleDetail->product_id);
            $cart->add([
                'id' => $saleDetail->product_id,
                'name' => $saleDetail->product_name,
                'qty' => $saleDetail->quantity,
                'price' => $saleDetail->price,
                'weight' => 1,
                'options' => [
                    'product_discount' => $saleDetail->product_discount_amount,
                    'product_discount_type' => $saleDetail->product_discount_type,
                    'sub_total' => $saleDetail->sub_total,
                    'code' => $saleDetail->product_code,
                    'stock' => $product->product_quantity,
                    'product_tax' => $saleDetail->product_tax_amount,
                    'unit_price' => $saleDetail->unit_price,
                ],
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

        $shippingAmount = round((float) $request->shipping_amount, 2);
        $totalAmount = round((float) $cart->total(2, '.', '') + $shippingAmount, 2);
        $paidAmount = (float) $sale->paid_amount;

        if ($paidAmount > $totalAmount) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Total baru tidak boleh lebih kecil daripada pembayaran yang sudah tercatat.',
            ]);
        }

        $dueAmount = round($totalAmount - $paidAmount, 2);
        $paymentStatus = $dueAmount <= 0
            ? 'Paid'
            : ($paidAmount > 0 ? 'Partial' : 'Unpaid');

        DB::transaction(function () use (
            $request,
            $sale,
            $cart,
            $cartItems,
            $shippingAmount,
            $totalAmount,
            $paidAmount,
            $dueAmount,
            $paymentStatus
        ) {
            $sale->saleDetails()->delete();
            $sale->update([
                'date' => $request->date,
                'customer_id' => $request->customer_id,
                'customer_name' => Customer::findOrFail($request->customer_id)->customer_name,
                'tax_percentage' => $request->tax_percentage,
                'discount_percentage' => $request->discount_percentage,
                'shipping_amount' => (int) round($shippingAmount * 100),
                'paid_amount' => (int) round($paidAmount * 100),
                'change_amount' => 0,
                'total_amount' => (int) round($totalAmount * 100),
                'due_amount' => (int) round($dueAmount * 100),
                'status' => $request->status,
                'payment_status' => $paymentStatus,
                'payment_method' => $request->payment_method,
                'note' => $request->note,
                'tax_amount' => (int) round((float) $cart->tax(2, '.', '') * 100),
                'discount_amount' => (int) round((float) $cart->discount(2, '.', '') * 100),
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
                    'price' => (int) round((float) $item->price * 100),
                    'unit_price' => (int) round((float) $item->options->unit_price * 100),
                    'sub_total' => (int) round((float) $item->options->sub_total * 100),
                    'product_discount_amount' => (int) round((float) $item->options->product_discount * 100),
                    'product_discount_type' => $item->options->product_discount_type,
                    'product_tax_amount' => (int) round((float) $item->options->product_tax * 100),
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

    public function destroy(Sale $sale)
    {
        abort_if(Gate::denies('delete_sales'), 403);

        if ($sale->status !== 'Pending' || $sale->salePayments()->exists()) {
            throw ValidationException::withMessages([
                'sale' => 'Hanya penjualan Pending tanpa pembayaran yang dapat dihapus. Gunakan Void untuk membatalkan transaksi.',
            ]);
        }

        DB::transaction(function () use ($sale) {
            $sale->delete();
        });

        toast('Sale Deleted!', 'warning');

        return redirect()->route('sales.index');
    }
}
