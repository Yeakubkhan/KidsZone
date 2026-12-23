@extends('layouts.app')
@section('title', 'Order placed')

@section('content')
<div class="container" style="max-width:760px">
    <div class="card" style="text-align:center;margin:44px 0 10px;padding:44px 30px">
        <div class="success-icon"><i class="fa-solid fa-check"></i></div>
        <h1 style="margin:0 0 8px;font-size:30px">Thank you! Your order is placed.</h1>
        <p style="color:var(--muted)">Order number: <b style="color:var(--navy)">{{ $order->order_number }}</b><br>
            We will call {{ $order->phone }} to confirm your order shortly.</p>
        <div style="text-align:left;max-width:520px;margin:26px auto 0">
            @foreach($order->items as $item)
                <div class="summary-row"><span>{{ $item->product_name }} x {{ $item->quantity }}</span><b>৳{{ number_format((float) $item->subtotal) }}</b></div>
            @endforeach
            <div class="summary-row"><span>Delivery</span><b>৳{{ number_format((float) $order->delivery_charge) }}</b></div>
            @if((float) $order->discount > 0)
                <div class="summary-row"><span>Discount</span><b style="color:#15803d">-৳{{ number_format((float) $order->discount) }}</b></div>
            @endif
            <div class="summary-row total"><span>Total ({{ $order->payment_method_label }})</span><span>৳{{ number_format((float) $order->total) }}</span></div>
        </div>
        @if($order->canPayWithBkash() && $order->isBkashGateway())
            <form action="{{ route('account.orders.pay-bkash', $order) }}" method="POST" style="margin-top:24px">
                @csrf
                <button type="submit" class="btn"><i class="fa-solid fa-mobile-screen"></i> Pay ৳{{ number_format((float) $order->total) }} with bKash</button>
            </form>
        @endif
        <div style="display:flex;gap:12px;justify-content:center;margin-top:28px;flex-wrap:wrap">
            <a href="{{ route('track', ['order_number' => $order->order_number, 'phone' => $order->phone]) }}" class="btn">
                <i class="fa-solid fa-box"></i> Track your order
            </a>
            <a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline">View in my account</a>
            <a href="{{ route('shop') }}" class="btn btn-outline">Continue shopping</a>
        </div>
    </div>
</div>
@endsection
