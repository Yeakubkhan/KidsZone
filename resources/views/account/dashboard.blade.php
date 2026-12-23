@extends('layouts.account')
@section('title', 'My Account')
@section('panel')
    <div class="panel-head"><h1>Hello, {{ auth()->user()->name }}</h1>
        <a href="{{ route('shop') }}" class="btn btn-sm"><i class="fa-solid fa-bag-shopping"></i> Shop now</a></div>
    <div class="stat-grid">
        <div class="stat-card"><span class="stat-icon"><i class="fa-solid fa-box"></i></span>
            <div><b>{{ $stats['total_orders'] }}</b><small>Total orders</small></div></div>
        <div class="stat-card"><span class="stat-icon"><i class="fa-solid fa-truck-fast"></i></span>
            <div><b>{{ $stats['pending_orders'] }}</b><small>Orders in progress</small></div></div>
        <div class="stat-card"><span class="stat-icon"><i class="fa-solid fa-circle-check"></i></span>
            <div><b>{{ $stats['delivered_orders'] }}</b><small>Delivered</small></div></div>
        <div class="stat-card"><span class="stat-icon"><i class="fa-regular fa-heart"></i></span>
            <div><b>{{ $stats['wishlist_count'] }}</b><small>Wishlist items</small></div></div>
    </div>
    <h2 style="font-size:20px">Recent orders</h2>
    @php $orders = $recentOrders; @endphp

    @if($orders->isEmpty())
        <div class="card empty-state">
            <i class="fa-solid fa-box-open"></i><h3>No orders yet</h3>
            <p>When you place an order it will show up here.</p>
            <a href="{{ route('shop') }}" class="btn">Start shopping</a>
        </div>
    @else
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($orders as $order)
                <tr>
                    <td><b>{{ $order->order_number }}</b></td>
                    <td>{{ $order->created_at->format('d M Y') }}</td>
                    <td>{{ $order->items_count }}</td>
                    <td>৳{{ number_format((float) $order->total) }}</td>
                    <td><span class="status status-{{ $order->status }}">{{ $order->status_label }}</span></td>
                    <td><a class="btn btn-outline btn-sm" href="{{ route('account.orders.show', $order) }}">View</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif

@endsection
