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
use Modules\Product\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\Sale\Entities\Sale;
use Modules\Sale\Entities\SaleDetails;
use Modules\Sale\Entities\SalePayment;
use Modules\Sale\Http\Requests\StorePosSaleRequest;

class PosController extends Controller
{
    public function index()
    {
        abort_if(Gate::denies('create_pos_sales'), 403);

        Cart::instance('sale')->destroy();

        $customers = Customer::all();
        $product_categories = Category::all();

        return view('sale::pos.index', compact('product_categories', 'customers'));
    }

    public function store(
        StorePosSaleRequest $request,
        StockMovementService $stockMovementService,
        SalePaymentCalculator $paymentCalculator
    ) {
        $validated = $request->validated();
        $cart = Cart::instance('sale');
        $cartItems = $cart->content();

        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang penjualan tidak boleh kosong.',
            ]);
        }

        $sale = DB::transaction(function () use (
            $validated,
            $cartItems,
            $stockMovementService,
            $paymentCalculator
        ) {
            $customer = Customer::findOrFail($validated['customer_id']);
            $taxPercentage = (float) $validated['tax_percentage'];
            $discountPercentage = (float) $validated['discount_percentage'];
            $shippingAmount = round((float) $validated['shipping_amount'], 2);
            $lines = [];
            $subtotal = 0.0;

            foreach ($cartItems as $cartItem) {
                $product = Product::whereKey($cartItem->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = filter_var($cartItem->qty, FILTER_VALIDATE_INT);
                if (!$quantity || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'cart' => 'Jumlah produk tidak valid.',
                    ]);
                }

                if ($product->product_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->product_name} tidak mencukupi.",
                    ]);
                }

                $basePrice = (float) $product->product_price;
                $taxRate = (float) ($product->product_order_tax ?? 0);
                $productTax = 0.0;
                $unitPrice = $basePrice;

                if ((int) $product->product_tax_type === 1) {
                    $productTax = $basePrice * ($taxRate / 100);
                    $grossPrice = $basePrice + $productTax;
                } elseif ((int) $product->product_tax_type === 2) {
                    $productTax = $taxRate > 0
                        ? $basePrice * ($taxRate / (100 + $taxRate))
                        : 0.0;
                    $unitPrice = $basePrice - $productTax;
                    $grossPrice = $basePrice;
                } else {
                    $grossPrice = $basePrice;
                }

                $itemDiscount = (float) ($cartItem->options->product_discount ?? 0);
                if ($itemDiscount < 0 || $itemDiscount > $grossPrice) {
                    throw ValidationException::withMessages([
                        'cart' => "Diskon {$product->product_name} tidak valid.",
                    ]);
                }

                $discountRatio = $grossPrice > 0
                    ? ($grossPrice - $itemDiscount) / $grossPrice
                    : 0.0;
                $finalUnitPrice = max(0, $grossPrice - $itemDiscount);
                $lineSubtotal = round($finalUnitPrice * $quantity, 2);
                $lineProductTax = round($productTax * $discountRatio * $quantity, 2);
                $subtotal += $lineSubtotal;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => round($unitPrice, 2),
                    'final_unit_price' => round($finalUnitPrice, 2),
                    'subtotal' => $lineSubtotal,
                    'discount' => round($itemDiscount, 2),
                    'product_tax' => $lineProductTax,
                ];
            }

            $subtotal = round($subtotal, 2);
            $discountAmount = round($subtotal * ($discountPercentage / 100), 2);
            $taxableAmount = max(0, $subtotal - $discountAmount);
            $taxAmount = round($taxableAmount * ($taxPercentage / 100), 2);
            $totalAmount = round($taxableAmount + $taxAmount + $shippingAmount, 2);

            // paid_amount dari form berarti uang diterima, bukan selalu nominal yang dibukukan.
            $payment = $paymentCalculator->calculate(
                $totalAmount,
                (float) $validated['paid_amount'],
                $validated['payment_method']
            );

            if ($customer->isWalkIn() && $payment['due_cents'] > 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Pelanggan Umum wajib membayar lunas. Pilih pelanggan terdaftar untuk pembayaran sebagian.',
                ]);
            }

            $sale = Sale::create([
                'date' => now()->format('Y-m-d'),
                'customer_id' => $customer->id,
                'customer_name' => $customer->customer_name,
                'tax_percentage' => $taxPercentage,
                'tax_amount' => (int) round($taxAmount * 100),
                'discount_percentage' => $discountPercentage,
                'discount_amount' => (int) round($discountAmount * 100),
                'shipping_amount' => (int) round($shippingAmount * 100),
                'total_amount' => $payment['total_cents'],
                'paid_amount' => $payment['paid_cents'],
                'change_amount' => $payment['change_cents'],
                'due_amount' => $payment['due_cents'],
                'status' => 'Completed',
                'payment_status' => $payment['payment_status'],
                'payment_method' => $validated['payment_method'],
                'note' => $validated['note'] ?? null,
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];

                SaleDetails::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->product_name,
                    'product_code' => $product->product_code,
                    'quantity' => $line['quantity'],
                    'price' => (int) round($line['final_unit_price'] * 100),
                    'unit_price' => (int) round($line['unit_price'] * 100),
                    'sub_total' => (int) round($line['subtotal'] * 100),
                    'product_discount_amount' => (int) round($line['discount'] * 100),
                    'product_discount_type' => 'fixed',
                    'product_tax_amount' => (int) round($line['product_tax'] * 100),
                ]);

                $stockMovementService->record(
                    $product->id,
                    $line['quantity'],
                    'OUT',
                    'sale',
                    Sale::class,
                    $sale->id,
                    'POS sale ' . $sale->reference
                );
            }

            // Pembukuan pembayaran dibatasi sebesar nilai tagihan; kelebihan tersimpan sebagai change_amount.
            if ($payment['paid_cents'] > 0) {
                SalePayment::create([
                    'date' => now()->format('Y-m-d'),
                    'reference' => 'INV/' . $sale->reference,
                    'amount' => $payment['paid_amount'],
                    'sale_id' => $sale->id,
                    'payment_method' => $validated['payment_method'],
                ]);
            }

            return $sale;
        });

        $cart->destroy();

        toast('Transaksi POS berhasil disimpan.', 'success');

        return redirect()->route('sales.index');
    }
}
