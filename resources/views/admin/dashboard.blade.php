@extends('layouts.admin')
@section('title', 'Dashboard')
@section('panel')
    <div class="panel-head">
        <h1>Dashboard</h1>
        <a href="{{ route('admin.products.create') }}" class="btn btn-sm"><i class="fa-solid fa-plus"></i> Add product</a>
    </div>

    <div class="stat-grid">
        <div class="stat-card"><span class="stat-icon"><i class="fa-solid fa-money-bill-wave"></i></span>
            <div><b>৳{{ number_format($stats['revenue']) }}</b><small>Delivered revenue</small></div></div>
        <div class="stat-card"><span class="stat-icon"><i class="fa-solid fa-bag-shopping"></i></span>
            <div><b>{{ $stats['orders'] }}</b><small>Total orders ({{ $stats['pending_orders'] }} pending)</small></div></div>
        <div class="stat-card"><span class="stat-icon"><i class="fa-solid fa-box"></i></span>
            <div><b>{{ $stats['products'] }}</b><small>Products</small></div></div>
        <div class="stat-card"><span class="stat-icon"><i class="fa-solid fa-users"></i></span>
            <div><b>{{ $stats['customers'] }}</b><small>Customers</small></div></div>
    </div>

    <div class="panel-grid">
        <div>
            <div class="card" style="margin-bottom:22px">
                <h3 style="margin-top:0">Delivered sales - last 7 days</h3>
                <div class="bar-chart">
                    @foreach($sales as $day)
                        <div class="bar-col">
                            <span class="bar-val">{{ $day['total'] > 0 ? '৳'.number_format($day['total']) : '' }}</span>
                            <div class="bar" style="height:{{ max(4, round($day['total'] / $maxSale * 120)) }}px"></div>
                            <small>{{ $day['label'] }}</small>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <h3 style="margin-top:0">Recent orders</h3>
                <div class="table-wrap" style="border:0">
                    <table class="table" style="min-width:520px">
                        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td><b>{{ $order->order_number }}</b><br><small style="color:var(--muted)">{{ $order->created_at->format('d M, h:i A') }}</small></td>
                                <td>{{ $order->customer_name }}<br><small style="color:var(--muted)">{{ $order->phone }}</small></td>
                                <td>৳{{ number_format((float) $order->total) }}</td>
                                <td><span class="status status-{{ $order->status }}">{{ $order->status_label }}</span></td>
                                <td><a class="btn btn-outline btn-sm" href="{{ route('admin.orders.show', $order) }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="color:var(--muted)">No orders yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            <div class="card" style="margin-bottom:22px">
                <h3 style="margin-top:0">Orders by status</h3>
                @foreach(\App\Models\Order::STATUSES as $status)
                    <div class="summary-row">
                        <span class="status status-{{ $status }}">{{ ucfirst($status) }}</span>
                        <b>{{ $byStatus[$status] ?? 0 }}</b>
                    </div>
                @endforeach
            </div>
            <div class="card">
                <h3 style="margin-top:0">Low stock products</h3>
                @forelse($lowStock as $product)
                    <div style="display:flex;gap:12px;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7">
                        <img class="thumb" src="{{ $product->image_url }}" alt="{{ $product->name }}">
                        <div style="flex:1"><b style="font-size:13.5px;display:block;line-height:1.3">{{ $product->name }}</b>
                            <small style="color:{{ $product->stock === 0 ? '#e11d48' : '#b45309' }};font-weight:700">
                                {{ $product->stock === 0 ? 'Out of stock' : $product->stock.' left' }}</small></div>
                        <a class="btn btn-outline btn-sm" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                    </div>
                @empty
                    <p style="color:var(--muted);margin:0">All products are well stocked.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
