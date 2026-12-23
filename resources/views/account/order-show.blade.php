@extends('layouts.account')
@section('title', 'Order '.$order->order_number)
@section('panel')
    <div class="panel-head">
        <h1>Order {{ $order->order_number }}</h1>
        <span style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <a href="{{ route('account.orders.invoice', $order) }}" class="btn btn-sm"><i class="fa-solid fa-file-invoice"></i> Download Invoice</a>
            <span class="status status-{{ $order->status }}">{{ $order->status_label }}</span>
        </span>
    </div>
    <div class="card" style="margin-bottom:22px">
        <h3 style="margin-top:0">Order tracking</h3>
        @include('partials.order-timeline', ['order' => $order])
        <p style="color:var(--muted);font-size:13.5px">Placed on {{ $order->created_at->format('d M Y, h:i A') }}.
            Public tracking link:
            <a href="{{ route('track', ['order_number' => $order->order_number, 'phone' => $order->phone]) }}" style="color:var(--orange);font-weight:600">track this order</a>
        </p>
        @if($order->canPayWithBkash())
            <form action="{{ route('account.orders.pay-bkash', $order) }}" method="POST" style="margin-bottom:12px">
                @csrf
                <button type="submit" class="btn">
                    <i class="fa-solid fa-mobile-screen"></i>
                    {{ $order->isBkashGateway() ? 'Pay' : 'Pay online' }} ৳{{ number_format((float) $order->total) }} with bKash
                </button>
                @if($order->gateway_status)
                    <small style="color:var(--muted);margin-left:8px">Last bKash attempt: {{ str_replace('_', ' ', $order->gateway_status) }}</small>
                @endif
            </form>
        @endif
        @if($order->status === 'pending')
            <form action="{{ route('account.orders.cancel', $order) }}" method="POST" data-confirm="Cancel this order?">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm" style="color:#e11d48;border-color:#fda4af">
                    <i class="fa-solid fa-ban"></i> Cancel order
                </button>
            </form>
        @endif
    </div>
    <div class="panel-grid">
        <div class="card">
            <h3 style="margin-top:0">Items</h3>
            @foreach($order->items as $item)
                <div style="display:flex;gap:12px;align-items:center;padding:9px 0;border-bottom:1px solid #eef2f7">
                    @if($item->product)
                        <img src="{{ $item->product->image_url }}" alt="{{ $item->product_name }}" style="width:52px;height:52px;object-fit:cover;border-radius:10px">
                    @endif
                    <div style="flex:1"><b style="font-size:13.5px;display:block">{{ $item->product_name }}</b>
                        <small style="color:var(--muted)">৳{{ number_format((float) $item->price) }} x {{ $item->quantity }}</small></div>
                    <b>৳{{ number_format((float) $item->subtotal) }}</b>
                </div>
            @endforeach
            <div class="summary-row" style="margin-top:10px"><span>Subtotal</span><b>৳{{ number_format((float) $order->subtotal) }}</b></div>
            @if((float) $order->discount > 0)
                <div class="summary-row"><span>Discount</span><b style="color:#15803d">-৳{{ number_format((float) $order->discount) }}</b></div>
            @endif
            <div class="summary-row"><span>Delivery</span><b>৳{{ number_format((float) $order->delivery_charge) }}</b></div>
            <div class="summary-row total"><span>Total</span><span>৳{{ number_format((float) $order->total) }}</span></div>
        </div>
        <div class="card">
            <h3 style="margin-top:0">Delivery &amp; payment</h3>
            <dl class="kv" style="grid-template-columns:110px 1fr">
                <dt>Name</dt><dd>{{ $order->customer_name }}</dd>
                <dt>Phone</dt><dd>{{ $order->phone }}</dd>
                <dt>Address</dt><dd>{{ $order->address }}, {{ $order->area ? $order->area.', ' : '' }}{{ $order->city }}</dd>
                <dt>Payment</dt><dd>{{ $order->payment_method_label }}
                    <span class="status status-{{ $order->payment_status }}">{{ $order->payment_status }}</span></dd>
                @if($order->transaction_id)<dt>TrxID</dt><dd>{{ $order->transaction_id }}</dd>@endif
                @if($order->paid_at)<dt>Paid at</dt><dd>{{ $order->paid_at->format('d M Y, h:i A') }}</dd>@endif
                @if($order->notes)<dt>Notes</dt><dd>{{ $order->notes }}</dd>@endif
            </dl>
        </div>
    </div>
@endsection
