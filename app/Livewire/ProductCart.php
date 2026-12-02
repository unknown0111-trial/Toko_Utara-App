<?php

namespace App\Livewire;

use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Modules\Product\Entities\Product;

class ProductCart extends Component
{
    public $listeners = ['productSelected', 'discountModalRefresh'];
    public $cart_instance;
    public $global_discount;
    public $global_tax;
    public $shipping;
    public $quantity;
    public $check_quantity;
    public $discount_type;
    public $item_discount;
    public $unit_price;
    public $data;

    private $product;

    public function mount($cartInstance, $data = null)
    {
        $this->cart_instance = $cartInstance;

        if ($data) {
            $this->data = $data;
            $this->global_discount = $data->discount_percentage;
            $this->global_tax = $data->tax_percentage;
            $this->shipping = $data->shipping_amount;
            $this->updatedGlobalTax();
            $this->updatedGlobalDiscount();

            foreach (Cart::instance($this->cart_instance)->content() as $cartItem) {
                $this->check_quantity[$cartItem->id] = [$cartItem->options->stock];
                $this->quantity[$cartItem->id] = $cartItem->qty;
                $this->unit_price[$cartItem->id] = $cartItem->price;
                $this->discount_type[$cartItem->id] = $cartItem->options->product_discount_type;
                if ($cartItem->options->product_discount_type === 'fixed') {
                    $this->item_discount[$cartItem->id] = $cartItem->options->product_discount;
                } elseif ($cartItem->options->product_discount_type === 'percentage' && $cartItem->price > 0) {
                    $this->item_discount[$cartItem->id] = round(100 * ($cartItem->options->product_discount / $cartItem->price));
                }
            }
        } else {
            $this->global_discount = 0;
            $this->global_tax = 0;
            $this->shipping = 0.00;
            $this->check_quantity = [];
            $this->quantity = [];
            $this->unit_price = [];
            $this->discount_type = [];
            $this->item_discount = [];
        }
    }

    public function render()
    {
        return view('livewire.product-cart', [
            'cart_items' => Cart::instance($this->cart_instance)->content(),
        ]);
    }

    public function productSelected($product)
    {
        $cart = Cart::instance($this->cart_instance);
        $exists = $cart->search(fn ($cartItem) => (int) $cartItem->id === (int) $product['id']);

        if ($exists->isNotEmpty()) {
            session()->flash('message', 'Product exists in the cart!');
            return;
        }

        $this->product = $product;
        $calculated = $this->calculate($product);
        $cart->add([
            'id' => $product['id'],
            'name' => $product['product_name'],
            'qty' => 1,
            'price' => $calculated['price'],
            'weight' => 1,
            'options' => [
                'product_discount' => 0.00,
                'product_discount_type' => 'fixed',
                'original_price' => $calculated['price'],
                'sub_total' => $calculated['sub_total'],
                'code' => $product['product_code'],
                'stock' => $product['product_quantity'],
                'unit' => $product['product_unit'],
                'product_tax' => $calculated['product_tax'],
                'unit_price' => $calculated['unit_price'],
            ],
        ]);

        $this->check_quantity[$product['id']] = $product['product_quantity'];
        $this->quantity[$product['id']] = 1;
        $this->discount_type[$product['id']] = 'fixed';
        $this->item_discount[$product['id']] = 0;
    }

    public function removeItem($row_id)
    {
        Cart::instance($this->cart_instance)->remove($row_id);
    }

    public function updatedGlobalTax()
    {
        Cart::instance($this->cart_instance)->setGlobalTax((int) $this->global_tax);
    }

    public function updatedGlobalDiscount()
    {
        Cart::instance($this->cart_instance)->setGlobalDiscount((int) $this->global_discount);
    }

    public function updateQuantity($row_id, $product_id)
    {
        $cart = Cart::instance($this->cart_instance);
        $item = $cart->get($row_id);
        if ((int) $item->id !== (int) $product_id) {
            throw ValidationException::withMessages(['quantity' => 'Invalid cart item.']);
        }

        $quantity = filter_var($this->quantity[$product_id] ?? null, FILTER_VALIDATE_INT);
        if (!$quantity || $quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be at least 1.']);
        }

        if (in_array($this->cart_instance, ['sale', 'purchase_return'], true)) {
            $product = Product::findOrFail($product_id);
            if ($quantity > $product->product_quantity) {
                $this->quantity[$product_id] = $item->qty;
                session()->flash('message', 'The requested quantity is not available in stock.');
                return;
            }
        }

        $cart->update($row_id, $quantity);
        $item = $cart->get($row_id);
        $cart->update($row_id, ['options' => [
            'sub_total' => $item->price * $item->qty,
            'code' => $item->options->code,
            'stock' => $item->options->stock,
            'unit' => $item->options->unit,
            'product_tax' => $item->options->product_tax,
            'unit_price' => $item->options->unit_price,
            'product_discount' => $item->options->product_discount,
            'product_discount_type' => $item->options->product_discount_type,
            'original_price' => $item->options->original_price ?? ($item->price + $item->options->product_discount),
        ]]);
    }

    public function updatedDiscountType($value, $name)
    {
        $this->item_discount[$name] = 0;
    }

    public function discountModalRefresh($product_id, $row_id)
    {
        $this->updateQuantity($row_id, $product_id);
    }

    public function setProductDiscount($row_id, $product_id)
    {
        $cart = Cart::instance($this->cart_instance);
        $item = $cart->get($row_id);
        if ((int) $item->id !== (int) $product_id) {
            throw ValidationException::withMessages(['discount' => 'Invalid cart item.']);
        }

        $originalPrice = (float) ($item->options->original_price ?? ($item->price + $item->options->product_discount));
        $discount = (float) ($this->item_discount[$product_id] ?? 0);
        $type = $this->discount_type[$product_id] ?? 'fixed';
        if ($discount < 0 || !in_array($type, ['fixed', 'percentage'], true)) {
            throw ValidationException::withMessages(['discount' => 'Invalid discount.']);
        }
        if ($type === 'percentage' && $discount > 100) {
            throw ValidationException::withMessages(['discount' => 'Percentage discount cannot exceed 100%.']);
        }
        if ($type === 'fixed' && $discount > $originalPrice) {
            throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the product price.']);
        }

        $discountAmount = $type === 'percentage' ? $originalPrice * ($discount / 100) : $discount;
        $newPrice = max(0, $originalPrice - $discountAmount);
        $cart->update($row_id, [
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

        session()->flash('discount_message' . $product_id, 'Discount added to the product!');
    }

    public function updatePrice($row_id, $product_id)
    {
        // Livewire action dapat dipanggil langsung; menyembunyikan tombol di Blade saja tidak cukup.
        abort_unless(Gate::allows('edit_product_prices'), 403);

        $product = Product::findOrFail($product_id);
        $cart = Cart::instance($this->cart_instance);
        $item = $cart->get($row_id);
        if ((int) $item->id !== (int) $product->id) {
            throw ValidationException::withMessages(['price' => 'Invalid cart item.']);
        }

        $newPrice = $this->unit_price[$product->id] ?? null;
        if (!is_numeric($newPrice) || (float) $newPrice < 0) {
            throw ValidationException::withMessages(['price' => 'Harga produk harus berupa angka nol atau lebih.']);
        }

        $calculated = $this->calculate($product, (float) $newPrice);
        $cart->update($row_id, [
            'price' => $calculated['price'],
            'options' => [
                'sub_total' => $calculated['sub_total'] * $item->qty,
                'code' => $item->options->code,
                'stock' => $item->options->stock,
                'unit' => $item->options->unit,
                'product_tax' => $calculated['product_tax'],
                'unit_price' => $calculated['unit_price'],
                'product_discount' => 0,
                'product_discount_type' => 'fixed',
                'original_price' => $calculated['price'],
            ],
        ]);
        $this->unit_price[$product->id] = (float) $newPrice;
    }

    public function calculate($product, $new_price = null)
    {
        if ($new_price !== null) {
            $productPrice = (float) $new_price;
        } else {
            $this->unit_price[$product['id']] = $product['product_price'];
            if (in_array($this->cart_instance, ['purchase', 'purchase_return'], true)) {
                $this->unit_price[$product['id']] = $product['product_cost'];
            }
            $productPrice = (float) $this->unit_price[$product['id']];
        }

        $taxRate = (float) ($product['product_order_tax'] ?? 0);
        if ((int) $product['product_tax_type'] === 1) {
            $productTax = $productPrice * ($taxRate / 100);
            $price = $productPrice + $productTax;
            $unitPrice = $productPrice;
        } elseif ((int) $product['product_tax_type'] === 2) {
            $price = $productPrice;
            $productTax = $taxRate > 0 ? $price * ($taxRate / (100 + $taxRate)) : 0;
            $unitPrice = $price - $productTax;
        } else {
            $price = $productPrice;
            $unitPrice = $productPrice;
            $productTax = 0;
        }

        return [
            'price' => round($price, 2),
            'unit_price' => round($unitPrice, 2),
            'product_tax' => round($productTax, 2),
            'sub_total' => round($price, 2),
        ];
    }
}
