@extends('layouts.admin')
@section('title', 'Orders')
@section('panel')
    <div class="panel-head"><h1>Orders</h1></div>
    <div class="toolbar" style="gap:8px">
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm {{ ! request('status') ? '' : 'btn-outline' }}">All</a>
        @foreach(\App\Models\Order::STATUSES as $status)
            <a href="{{ route('admin.orders.index', ['status' => $status]) }}"
               class="btn btn-sm {{ request('status') === $status ? '' : 'btn-outline' }}">{{ ucfirst($status) }}</a>
        @endforeach
    </div>
    <form class="toolbar" action="{{ route('admin.orders.index') }}" method="GET">
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <input class="form-control grow" type="search" name="search" value="{{ request('search') }}" placeholder="Search order number, phone or customer name...">
        <button class="btn btn-navy" type="submit">Search</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr>
                <td><b>{{ $order->order_number }}</b><br><small style="color:var(--muted)">{{ $order->created_at->format('d M Y, h:i A') }}</small></td>
                <td>{{ $order->customer_name }}<br><small style="color:var(--muted)">{{ $order->phone }}</small></td>
                <td>{{ $order->items_count }}</td>
                <td>৳{{ number_format((float) $order->total) }}</td>
                <td>{{ $order->payment_method_label }}<br>
                    <span class="status status-{{ $order->payment_status }}">{{ $order->payment_status }}</span></td>
                <td><span class="status status-{{ $order->status }}">{{ $order->status_label }}</span></td>
                <td style="white-space:nowrap">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.orders.show', $order) }}" title="Manage order"><i class="fa-solid fa-eye"></i> Manage</a>
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.orders.invoice', $order) }}" title="Download invoice PDF" aria-label="Download invoice for {{ $order->order_number }}"><i class="fa-solid fa-file-invoice"></i></a>
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.orders.delivery-slip', $order) }}" title="Download delivery slip PDF" aria-label="Download delivery slip for {{ $order->order_number }}"><i class="fa-solid fa-truck"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" style="color:var(--muted)">No orders found.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $orders->links('partials.pagination') }}
@endsection
