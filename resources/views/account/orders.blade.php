@extends('layouts.account')
@section('title', 'My Orders')
@section('panel')
    <div class="panel-head"><h1>My orders</h1></div>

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

    {{ $orders->links('partials.pagination') }}
@endsection
