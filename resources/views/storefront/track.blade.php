@extends('layouts.app')
@section('title', 'Track Your Order')

@section('content')
<div class="container" style="max-width:820px">
    <div class="page-head" style="text-align:center">
        <span class="eyebrow" style="justify-content:center">Order Tracking</span>
        <h1>Track your order</h1>
        <p style="margin:0 auto">Enter your order number and the phone number used at checkout.</p>
    </div>

    <form class="card" action="{{ route('track') }}" method="GET" style="margin:28px 0">
        <div class="form-row">
            <div class="form-group">
                <label for="order_number">Order number</label>
                <input class="form-control" id="order_number" name="order_number" value="{{ request('order_number') }}" placeholder="e.g. KZ-20261223-AB12" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone number</label>
                <input class="form-control" id="phone" name="phone" value="{{ request('phone') }}" placeholder="01XXXXXXXXX" required>
            </div>
        </div>
        <button class="btn btn-block" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Track order</button>
    </form>

    @if($order)
        <div class="card" style="margin-bottom:20px">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px">
                <h3 style="margin:0">Order {{ $order->order_number }}</h3>
                <span class="status status-{{ $order->status }}">{{ $order->status_label }}</span>
            </div>
            <p style="color:var(--muted);margin:6px 0 0">Placed on {{ $order->created_at->format('d M Y, h:i A') }} |
                {{ $order->payment_method_label }} | Total ৳{{ number_format((float) $order->total) }}</p>
            @include('partials.order-timeline', ['order' => $order])
            <div class="table-wrap" style="margin-top:18px">
                <table class="table" style="min-width:0">
                    <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
                    <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>৳{{ number_format((float) $item->price) }}</td>
                            <td>৳{{ number_format((float) $item->subtotal) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p style="color:var(--muted);font-size:13.5px;margin-bottom:0">
                Deliver to: {{ $order->customer_name }}, {{ $order->address }}, {{ $order->city }}
            </p>
        </div>
    @endif
</div>
@endsection
