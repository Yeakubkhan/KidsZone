@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('panel')
    <div class="panel-head">
        <h1>Order {{ $order->order_number }}</h1>
        <span style="display:flex;gap:8px;flex-wrap:wrap">
            <a href="{{ route('admin.orders.invoice', $order) }}" class="btn btn-sm"><i class="fa-solid fa-file-invoice"></i> Download Invoice</a>
            <a href="{{ route('admin.orders.delivery-slip', $order) }}" class="btn btn-navy btn-sm"><i class="fa-solid fa-truck"></i> Delivery Slip</a>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">Back to orders</a>
        </span>
    </div>
    <div class="card" style="margin-bottom:22px">
        @include('partials.order-timeline', ['order' => $order])
        <form action="{{ route('admin.orders.status', $order) }}" method="POST" style="margin-top:18px">
            @csrf
            <div class="form-row" style="grid-template-columns:1fr 1fr auto;align-items:end">
                <div class="form-group" style="margin:0"><label for="status">Order status</label>
                    <select class="form-control" id="status" name="status">
                        @foreach(\App\Models\Order::STATUSES as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select></div>
                <div class="form-group" style="margin:0"><label for="payment_status">Payment status</label>
                    <select class="form-control" id="payment_status" name="payment_status">
                        @foreach(['unpaid', 'paid', 'refunded'] as $ps)
                            <option value="{{ $ps }}" @selected($order->payment_status === $ps)>{{ ucfirst($ps) }}</option>
                        @endforeach
                    </select></div>
                <button class="btn" type="submit">Update order</button>
            </div>
            <small style="color:var(--muted)">Cancelling an order automatically restores product stock. Marking a COD order delivered sets payment to paid.</small>
        </form>
    </div>
    <div class="panel-grid">
        <div class="card">
            <h3 style="margin-top:0">Items</h3>
            @foreach($order->items as $item)
                <div style="display:flex;gap:12px;align-items:center;padding:9px 0;border-bottom:1px solid #eef2f7">
                    @if($item->product)
                        <img class="thumb" src="{{ $item->product->image_url }}" alt="{{ $item->product_name }}">
                    @endif
                    <div style="flex:1"><b style="font-size:13.5px;display:block">{{ $item->product_name }}</b>
                        <small style="color:var(--muted)">৳{{ number_format((float) $item->price) }} x {{ $item->quantity }}</small></div>
                    <b>৳{{ number_format((float) $item->subtotal) }}</b>
                </div>
            @endforeach
            <div class="summary-row" style="margin-top:10px"><span>Subtotal</span><b>৳{{ number_format((float) $order->subtotal) }}</b></div>
            @if((float) $order->discount > 0)
                <div class="summary-row"><span>Discount @if($order->coupon_code)({{ $order->coupon_code }})@endif</span>
                    <b style="color:#15803d">-৳{{ number_format((float) $order->discount) }}</b></div>
            @endif
            <div class="summary-row"><span>Delivery</span><b>৳{{ number_format((float) $order->delivery_charge) }}</b></div>
            <div class="summary-row total"><span>Total</span><span>৳{{ number_format((float) $order->total) }}</span></div>
        </div>
        <div class="card">
            <h3 style="margin-top:0">Customer &amp; delivery</h3>
            <dl class="kv" style="grid-template-columns:110px 1fr">
                <dt>Customer</dt><dd>{{ $order->customer_name }}</dd>
                <dt>Phone</dt><dd><a href="tel:{{ $order->phone }}" style="color:var(--orange);font-weight:600">{{ $order->phone }}</a></dd>
                <dt>Email</dt><dd>{{ $order->email ?? '-' }}</dd>
                <dt>Account</dt><dd>{{ $order->user->email ?? '-' }}</dd>
                <dt>Address</dt><dd>{{ $order->address }}, {{ $order->area ? $order->area.', ' : '' }}{{ $order->city }}</dd>
                <dt>Payment</dt><dd>{{ $order->payment_method_label }}
                    <span class="status status-{{ $order->payment_status }}">{{ $order->payment_status }}</span></dd>
                @if($order->transaction_id)<dt>TrxID</dt><dd><b>{{ $order->transaction_id }}</b></dd>@endif
                @if($order->gateway_payment_id)<dt>bKash Payment ID</dt><dd style="word-break:break-all">{{ $order->gateway_payment_id }}</dd>@endif
                @if($order->gateway_trx_id)<dt>bKash TrxID</dt><dd><b>{{ $order->gateway_trx_id }}</b></dd>@endif
                @if($order->gateway_status)<dt>Gateway status</dt><dd>{{ str_replace('_', ' ', $order->gateway_status) }}</dd>@endif
                @if($order->paid_at)<dt>Paid at</dt><dd>{{ $order->paid_at->format('d M Y, h:i A') }}</dd>@endif
                @if($order->notes)<dt>Notes</dt><dd>{{ $order->notes }}</dd>@endif
                <dt>Placed</dt><dd>{{ $order->created_at->format('d M Y, h:i A') }}</dd>
            </dl>
            @if($order->isBkashGateway() && $order->payment_status === 'paid' && $order->gateway_payment_id && $order->gateway_trx_id)
                <form action="{{ route('admin.orders.bkash-refund', $order) }}" method="POST"
                      data-confirm="Refund ৳{{ number_format((float) $order->total) }} to the customer's bKash account?" style="margin-top:16px">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" style="color:#e11d48;border-color:#fda4af">
                        <i class="fa-solid fa-rotate-left"></i> Refund via bKash
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
