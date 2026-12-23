<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\BkashException;
use App\Services\BkashService;
use App\Support\OrderPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user')->withCount('items');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(fn ($q) => $q->where('order_number', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('customer_name', 'like', $term));
        }
        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product']);

        return view('admin.orders.show', compact('order'));
    }

    public function invoice(Order $order)
    {
        return response(OrderPdf::invoice($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$order->order_number.'.pdf"',
        ]);
    }

    public function deliverySlip(Order $order)
    {
        return response(OrderPdf::deliverySlip($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="delivery-slip-'.$order->order_number.'.pdf"',
        ]);
    }

    public function bkashRefund(Order $order, BkashService $bkash)
    {
        if (! $order->isBkashGateway() || $order->payment_status !== 'paid'
            || ! $order->gateway_payment_id || ! $order->gateway_trx_id) {
            return back()->with('error', 'Only a paid bKash online payment can be refunded.');
        }

        try {
            $bkash->refund($order);
        } catch (BkashException $e) {
            return back()->with('error', 'bKash refund failed: '.$e->getMessage());
        }

        $order->update([
            'payment_status' => 'refunded',
            'gateway_status' => 'refunded',
        ]);

        return back()->with('success', 'bKash payment for order '.$order->order_number.' has been refunded.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'payment_status' => ['required', Rule::in(['unpaid', 'paid', 'refunded'])],
        ]);

        DB::transaction(function () use ($order, $data) {
            $order->load('items.product');
            if ($data['status'] === 'cancelled' && $order->status !== 'cancelled' && ! $order->stock_restored) {
                foreach ($order->items as $item) {
                    if ($item->product) {
                        $item->product->increment('stock', $item->quantity);
                        $item->product->decrement('sold_count', min($item->quantity, $item->product->sold_count));
                    }
                }
                $order->stock_restored = true;
            }
            $order->status = $data['status'];
            $order->payment_status = $data['payment_status'];
            if ($data['status'] === 'delivered' && ! $order->delivered_at) {
                $order->delivered_at = now();
                if ($order->payment_method === 'cod') {
                    $order->payment_status = 'paid';
                }
            }
            $order->save();
        });

        return back()->with('success', 'Order '.$order->order_number.' updated.');
    }
}
