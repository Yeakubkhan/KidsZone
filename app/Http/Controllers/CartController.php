<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        return view('storefront.cart', [
            'items' => Cart::items(),
            'subtotal' => Cart::subtotal(),
            'discount' => Cart::discount(),
            'coupon' => Cart::coupon(),
            'delivery' => Cart::deliveryCharge(),
            'total' => Cart::total(),
        ]);
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:99']]);
        $qty = $data['quantity'] ?? 1;
        $current = Cart::raw()[$product->id] ?? 0;
        if ($current + $qty > $product->stock) {
            return back()->with('error', 'Sorry, only '.$product->stock.' item(s) available in stock.');
        }
        Cart::add($product->id, $qty);

        if ($request->input('redirect') === 'checkout') {
            return redirect()->route('checkout.index');
        }

        return back()->with('success', $product->name.' added to cart.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['integer', 'min:0', 'max:99'],
        ]);
        foreach ($data['quantities'] as $productId => $qty) {
            $product = Product::find($productId);
            if ($product) {
                Cart::set((int) $productId, min((int) $qty, $product->stock));
            }
        }

        return back()->with('success', 'Cart updated.');
    }

    public function remove(Product $product)
    {
        Cart::remove($product->id);

        return back()->with('success', 'Item removed from cart.');
    }

    public function clear()
    {
        Cart::clear();

        return back()->with('success', 'Cart cleared.');
    }

    public function applyCoupon(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50']]);
        $coupon = Coupon::where('code', strtoupper(trim($data['code'])))->first();
        if (! $coupon || ! $coupon->isValidFor(Cart::subtotal())) {
            return back()->with('error', 'This coupon is not valid for your cart.');
        }
        session(['coupon_code' => $coupon->code]);

        return back()->with('success', 'Coupon '.$coupon->code.' applied.');
    }

    public function removeCoupon()
    {
        session()->forget('coupon_code');

        return back()->with('success', 'Coupon removed.');
    }
}
