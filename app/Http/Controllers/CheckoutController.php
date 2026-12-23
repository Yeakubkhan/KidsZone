<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\BkashException;
use App\Services\BkashService;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private BkashService $bkash)
    {
    }

    public function index()
    {
        if (Cart::items()->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        return view('storefront.checkout', [
            'items' => Cart::items(),
            'subtotal' => Cart::subtotal(),
            'discount' => Cart::discount(),
            'coupon' => Cart::coupon(),
            'bkashAvailable' => $this->bkash->isAvailable(),
            'bkashSandbox' => $this->bkash->isSandbox(),
        ]);
    }

    public function store(Request $request)
    {
        $paymentMethods = ['cod', 'bkash', 'nagad'];
        if ($this->bkash->isAvailable()) {
            array_splice($paymentMethods, 1, 0, ['bkash_gateway']);
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'area_type' => ['required', Rule::in(['inside_dhaka', 'outside_dhaka'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in($paymentMethods)],
            'transaction_id' => ['required_if:payment_method,bkash,nagad', 'nullable', 'string', 'max:100'],
        ]);

        $items = Cart::items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        try {
            $order = DB::transaction(function () use ($request, $data, $items) {
                $subtotal = 0.0;
                $lines = [];
                foreach ($items as $item) {
                    $product = Product::whereKey($item['product']->id)->lockForUpdate()->first();
                    if (! $product || ! $product->is_active || $product->stock < $item['quantity']) {
                        throw new \RuntimeException('insufficient_stock:'.($product->name ?? 'A product'));
                    }
                    $lineSubtotal = round((float) $product->price * $item['quantity'], 2);
                    $subtotal += $lineSubtotal;
                    $lines[] = [$product, $item['quantity'], $lineSubtotal];
                }
                $subtotal = round($subtotal, 2);
                $coupon = Cart::coupon();
                $discount = $coupon ? $coupon->discountFor($subtotal) : 0.0;
                $delivery = ($subtotal - $discount >= 2000)
                    ? 0.0
                    : ($data['area_type'] === 'outside_dhaka' ? 120.0 : 60.0);

                do {
                    $orderNumber = 'KZ-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
                } while (Order::where('order_number', $orderNumber)->exists());

                $order = Order::create([
                    'order_number' => $orderNumber,
                    'user_id' => $request->user()->id,
                    'customer_name' => $data['customer_name'],
                    'phone' => $data['phone'],
                    'email' => $data['email'] ?? $request->user()->email,
                    'address' => $data['address'],
                    'city' => $data['city'],
                    'area' => $data['area'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'delivery_charge' => $delivery,
                    'total' => round($subtotal - $discount + $delivery, 2),
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code,
                    'payment_method' => $data['payment_method'],
                    'payment_status' => 'unpaid',
                    'transaction_id' => $data['transaction_id'] ?? null,
                    'status' => 'pending',
                ]);

                foreach ($lines as [$product, $qty, $lineSubtotal]) {
                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'price' => $product->price,
                        'quantity' => $qty,
                        'subtotal' => $lineSubtotal,
                    ]);
                    $product->decrement('stock', $qty);
                    $product->increment('sold_count', $qty);
                }
                if ($coupon) {
                    $coupon->increment('used_count');
                }

                return $order;
            });
        } catch (\RuntimeException $e) {
            if (str_starts_with($e->getMessage(), 'insufficient_stock:')) {
                $name = substr($e->getMessage(), strlen('insufficient_stock:'));

                return redirect()->route('cart.index')
                    ->with('error', 'Sorry, '.$name.' does not have enough stock. Please adjust your cart.');
            }
            throw $e;
        }

        Cart::clear();

        if ($order->payment_method === 'bkash_gateway') {
            try {
                $payment = $this->bkash->createPayment($order);
            } catch (BkashException $e) {
                $order->update(['gateway_status' => 'create_failed']);

                return redirect()->route('account.orders.show', $order)
                    ->with('error', 'Your order '.$order->order_number.' is placed, but bKash payment could not be started: '
                        .$e->getMessage().' Use the Pay with bKash button to try again.');
            }

            $order->update([
                'gateway_payment_id' => $payment['paymentID'],
                'gateway_status' => 'created',
            ]);

            return redirect()->away($payment['bkashURL']);
        }

        return redirect()->route('checkout.success', $order->order_number);
    }

    public function success(Request $request, string $orderNumber)
    {
        $order = Order::with('items')
            ->where('order_number', $orderNumber)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return view('storefront.checkout-success', compact('order'));
    }
}
