<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Support\Collection;

class Cart
{
    public static function raw(): array
    {
        return session('cart', []);
    }

    public static function count(): int
    {
        return (int) array_sum(static::raw());
    }

    public static function add(int $productId, int $quantity = 1): void
    {
        $cart = static::raw();
        $cart[$productId] = ($cart[$productId] ?? 0) + $quantity;
        session(['cart' => $cart]);
    }

    public static function set(int $productId, int $quantity): void
    {
        $cart = static::raw();
        if ($quantity <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $quantity;
        }
        session(['cart' => $cart]);
    }

    public static function remove(int $productId): void
    {
        $cart = static::raw();
        unset($cart[$productId]);
        session(['cart' => $cart]);
    }

    public static function clear(): void
    {
        session()->forget(['cart', 'coupon_code']);
    }

    /** @return Collection<int, array{product: Product, quantity: int, subtotal: float}> */
    public static function items(): Collection
    {
        $raw = static::raw();
        if (empty($raw)) {
            return collect();
        }
        $products = Product::active()->with('category')->whereIn('id', array_keys($raw))->get()->keyBy('id');
        $items = collect();
        foreach ($raw as $id => $qty) {
            if (! $products->has($id)) {
                continue;
            }
            $product = $products[$id];
            $items->push([
                'product' => $product,
                'quantity' => (int) $qty,
                'subtotal' => round((float) $product->price * (int) $qty, 2),
            ]);
        }

        return $items;
    }

    public static function subtotal(): float
    {
        return round((float) static::items()->sum('subtotal'), 2);
    }

    public static function coupon(): ?Coupon
    {
        $code = session('coupon_code');
        if (! $code) {
            return null;
        }
        $coupon = Coupon::where('code', $code)->first();
        if (! $coupon || ! $coupon->isValidFor(static::subtotal())) {
            return null;
        }

        return $coupon;
    }

    public static function discount(): float
    {
        $coupon = static::coupon();

        return $coupon ? $coupon->discountFor(static::subtotal()) : 0.0;
    }

    public static function deliveryCharge(string $areaType = 'inside_dhaka'): float
    {
        if (static::items()->isEmpty()) {
            return 0.0;
        }
        if (static::subtotal() - static::discount() >= 2000) {
            return 0.0;
        }

        return $areaType === 'outside_dhaka' ? 120.0 : 60.0;
    }

    public static function total(string $areaType = 'inside_dhaka'): float
    {
        return round(static::subtotal() - static::discount() + static::deliveryCharge($areaType), 2);
    }
}
