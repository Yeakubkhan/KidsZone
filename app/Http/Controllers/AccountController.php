<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\OrderPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $stats = [
            'total_orders' => $user->orders()->count(),
            'pending_orders' => $user->orders()->whereIn('status', ['pending', 'confirmed', 'processing', 'shipped'])->count(),
            'delivered_orders' => $user->orders()->where('status', 'delivered')->count(),
            'wishlist_count' => $user->wishlists()->count(),
        ];
        $recentOrders = $user->orders()->withCount('items')->latest()->take(5)->get();

        return view('account.dashboard', compact('stats', 'recentOrders'));
    }

    public function orders(Request $request)
    {
        $orders = $request->user()->orders()->withCount('items')->latest()->paginate(10);

        return view('account.orders', compact('orders'));
    }

    public function orderShow(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        $order->load('items.product');

        return view('account.order-show', compact('order'));
    }

    public function invoice(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        return response(OrderPdf::invoice($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$order->order_number.'.pdf"',
        ]);
    }

    public function cancelOrder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        if ($order->status !== 'pending') {
            return back()->with('error', 'Only pending orders can be cancelled.');
        }
        DB::transaction(function () use ($order) {
            $order->load('items.product');
            if (! $order->stock_restored) {
                foreach ($order->items as $item) {
                    if ($item->product) {
                        $item->product->increment('stock', $item->quantity);
                        $item->product->decrement('sold_count', min($item->quantity, $item->product->sold_count));
                    }
                }
                $order->stock_restored = true;
            }
            $order->status = 'cancelled';
            $order->save();
        });

        return back()->with('success', 'Order '.$order->order_number.' has been cancelled.');
    }

    public function wishlist(Request $request)
    {
        $products = $request->user()->wishlistProducts()
            ->active()->with('category')->withCount('reviews')->withAvg('reviews', 'rating')
            ->latest('wishlists.created_at')->paginate(12);

        return view('account.wishlist', compact('products'));
    }

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);
        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }
        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed successfully.');
    }
}
