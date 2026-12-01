<?php

namespace App\Livewire\Pos;

use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Modules\Product\Entities\Product;
use Modules\People\Entities\Customer;

class Checkout extends Component
{
    public $listeners = ['productSelected', 'discountModalRefresh'];

    public $cart_instance;
    public $customers;
    public $global_discount;
    public $global_tax;
    public $shipping;
    public $quantity;
    public $check_quantity;
    public $discount_type;
    public $item_discount;
    public $data;
    public $customer_id;
    public $total_amount;

    public function mount($cartInstance, $customers)
    {
        $this->cart_instance = $cartInstance;
        $this->customers = $customers;
        $this->customer_id = Customer::where('customer_name', Customer::WALK_IN_NAME)->value('id');
        $this->global_discount = 0;
        $this->global_tax = 0;
        $this->shipping = 0;
        $this->check_quantity = [];
        $this->quantity = [];
        $this->discount_type = [];
        $this->item_discount = [];
        $this->total_amount = 0;
    }

    public function hydrate()
    {
        $this->total_amount = $this->calculateTotal();
    }

    public function render()
    {
        return view('livewire.pos.checkout', [
            'cart_items' => Cart::instance($this->cart_instance)->content()
        ]);
    }

    public function proceed()
    {
        if ($this->customer_id) {
            $this->dispatch('showCheckoutModal');
            return;
        }

        session()->flash('message', 'Please Select Customer!');
    }

    public function calculateTotal()
    {
        return (float) Cart::instance($this->cart_instance)->total()
            + (float) $this->shipping;
    }

    public function resetCart()
    {
        Cart::instance($this->cart_instance)->destroy();
        $this->total_amount = 0;
    }

    public function productSelected($productId)
    {
        $product = Product::findOrFail((int) $productId);

        if ($product->product_quantity < 1) {
            session()->flash('message', 'Product is out of stock.');
            return;
        }

        $cart = Cart::instance($this->cart_instance);

        $exists = $cart->search(
            fn ($item) => (int) $item->id === (int) $product->id
        );

        if ($exists->isNotEmpty()) {
            session()->flash('message', 'Product already exists in the cart.');
            return;
        }

        $calculated = $this->calculate($product);

        $cart->add([
            'id' => $product->id,
            'name' => $product->product_name,
            'qty' => 1,
            'price' => $calculated['price'],
            'weight' => 1,
            'options' => [
                'product_discount' => 0,
                'product_discount_type' => 'fixed',
                'original_price' => $calculated['price'],
                'sub_total' => $calculated['price'],
                'code' => $product->product_code,
                'stock' => $product->product_quantity,
                'unit' => $product->product_unit,
                'product_tax' => $calculated['product_tax'],
                'unit_price' => $calculated['unit_price'],
            ],
        ]);

        $this->check_quantity[$product->id] = $product->product_quantity;
        $this->quantity[$product->id] = 1;
        $this->discount_type[$product->id] = 'fixed';
        $this->item_discount[$product->id] = 0;
        $this->total_amount = $this->calculateTotal();
    }

    public function removeItem($rowId)
    {
        Cart::instance($this->cart_instance)->remove($rowId);
        $this->total_amount = $this->calculateTotal();
    }

    public function updatedGlobalTax($value)
    {
        $this->global_tax = max(0, min(100, (float) $value));
        Cart::instance($this->cart_instance)->setGlobalTax((int) $this->global_tax);
        $this->total_amount = $this->calculateTotal();
    }

    public function updatedGlobalDiscount($value)
    {
        $this->global_discount = max(0, min(100, (float) $value));
        Cart::instance($this->cart_instance)->setGlobalDiscount((int) $this->global_discount);
        $this->total_amount = $this->calculateTotal();
    }

    public function updateQuantity($rowId, $productId)
    {
        $cart = Cart::instance($this->cart_instance);
        $item = $cart->get($rowId);

        if ((int) $item->id !== (int) $productId) {
            throw ValidationException::withMessages([
                'quantity' => 'Invalid cart item.',
            ]);
        }

        $product = Product::findOrFail((int) $productId);
        $requestedQuantity = filter_var(
            $this->quantity[$productId] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$requestedQuantity || $requestedQuantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        if ($requestedQuantity > $product->product_quantity) {
            $this->check_quantity[$productId] = $product->product_quantity;
            $this->quantity[$productId] = $item->qty;

            session()->flash('message', 'The requested quantity is not available in stock.');
            return;
        }

        $cart->update($rowId, $requestedQuantity);

        $item = $cart->get($rowId);
        $cart->update($rowId, [
            'options' => [
                'product_discount' => $item->options->product_discount,
                'product_discount_type' => $item->options->product_discount_type,
                'original_price' => $item->options->original_price,
                'sub_total' => $item->price * $item->qty,
                'code' => $product->product_code,
                'stock' => $product->product_quantity,
                'unit' => $product->product_unit,
                'product_tax' => $item->options->product_tax,
                'unit_price' => $item->options->unit_price,
            ],
        ]);

        $this->check_quantity[$productId] = $product->product_quantity;
        $this->total_amount = $this->calculateTotal();
    }

    public function updatedDiscountType($value, $name)
    {
        $this->item_discount[$name] = 0;
    }

    public function discountModalRefresh($productId, $rowId)
    {
        $this->updateQuantity($rowId, $productId);
    }

    public function setProductDiscount($rowId, $productId)
    {
        $cart = Cart::instance($this->cart_instance);
        $item = $cart->get($rowId);

        if ((int) $item->id !== (int) $productId) {
            throw ValidationException::withMessages([
                'discount' => 'Invalid cart item.',
            ]);
        }

        $originalPrice = (float) $item->options->original_price;
        $discount = (float) ($this->item_discount[$productId] ?? 0);
        $type = $this->discount_type[$productId] ?? 'fixed';

        if ($discount < 0 || !in_array($type, ['fixed', 'percentage'], true)) {
            throw ValidationException::withMessages([
                'discount' => 'Invalid discount.',
            ]);
        }

        if ($type === 'percentage' && $discount > 100) {
            throw ValidationException::withMessages([
                'discount' => 'Percentage discount cannot exceed 100%.',
            ]);
        }

        if ($type === 'fixed' && $discount > $originalPrice) {
            throw ValidationException::withMessages([
                'discount' => 'Discount cannot exceed the product price.',
            ]);
        }

        $discountAmount = $type === 'percentage'
            ? $originalPrice * ($discount / 100)
            : $discount;

        $newPrice = max(0, $originalPrice - $discountAmount);

        $cart->update($rowId, [
            'price' => $newPrice,
            'options' => [
                'product_discount' => $discountAmount,
                'product_discount_type' => $type,
                'original_price' => $originalPrice,
                'sub_total' => $newPrice * $item->qty,
                'code' => $item->options->code,
                'stock' => $item->options->stock,
                'unit' => $item->options->unit,
                'product_tax' => $item->options->product_tax,
                'unit_price' => $item->options->unit_price,
            ],
        ]);

        $this->total_amount = $this->calculateTotal();
        session()->flash('discount_message' . $productId, 'Discount added to the product!');
    }

    public function calculate(Product $product)
    {
        $price = (float) $product->product_price;
        $taxRate = (float) ($product->product_order_tax ?? 0);
        $tax = 0;

        if ((int) $product->product_tax_type === 1) {
            $tax = $price * ($taxRate / 100);
            $unitPrice = $price;
            $price += $tax;
        } elseif ((int) $product->product_tax_type === 2) {
            $tax = $price * ($taxRate / (100 + $taxRate));
            $unitPrice = $price - $tax;
        } else {
            $unitPrice = $price;
        }

        return [
            'price' => round($price, 2),
            'unit_price' => round($unitPrice, 2),
            'product_tax' => round($tax, 2),
        ];
    }
}
