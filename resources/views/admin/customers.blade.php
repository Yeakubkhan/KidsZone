@extends('layouts.admin')
@section('title', 'Customers')
@section('panel')
    <div class="panel-head"><h1>Customers</h1></div>
    <form class="toolbar" action="{{ route('admin.customers') }}" method="GET">
        <input class="form-control grow" type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email or phone...">
        <button class="btn btn-navy" type="submit">Search</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Customer</th><th>Phone</th><th>Orders</th><th>Delivered total</th><th>Joined</th></tr></thead>
        <tbody>
        @forelse($customers as $customer)
            <tr>
                <td><b>{{ $customer->name }}</b><br><small style="color:var(--muted)">{{ $customer->email }}</small></td>
                <td>{{ $customer->phone ?? '-' }}</td>
                <td>{{ $customer->orders_count }}</td>
                <td>৳{{ number_format((float) ($customer->delivered_total ?? 0)) }}</td>
                <td>{{ $customer->created_at->format('d M Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:var(--muted)">No customers yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $customers->links('partials.pagination') }}
@endsection
