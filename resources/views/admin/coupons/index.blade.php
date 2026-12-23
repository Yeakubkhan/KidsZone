@extends('layouts.admin')
@section('title', 'Coupons')
@section('panel')
    <div class="panel-head"><h1>Coupons</h1>
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-sm"><i class="fa-solid fa-plus"></i> Add coupon</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Code</th><th>Discount</th><th>Min order</th><th>Used</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($coupons as $coupon)
            <tr>
                <td><b>{{ $coupon->code }}</b></td>
                <td>{{ $coupon->type === 'percent' ? number_format((float) $coupon->value).'%' : '৳'.number_format((float) $coupon->value) }}</td>
                <td>{{ $coupon->min_order ? '৳'.number_format((float) $coupon->min_order) : '-' }}</td>
                <td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</td>
                <td>{{ $coupon->expires_at ? $coupon->expires_at->format('d M Y') : 'Never' }}</td>
                <td><span class="status {{ $coupon->is_active ? 'status-delivered' : 'status-cancelled' }}">{{ $coupon->is_active ? 'Active' : 'Inactive' }}</span></td>
                <td><div class="action-btns">
                    <a href="{{ route('admin.coupons.edit', $coupon) }}" title="Edit"><i class="fa-solid fa-pen"></i></a>
                    <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" data-confirm="Delete this coupon?">
                        @csrf @method('DELETE')
                        <button type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="7" style="color:var(--muted)">No coupons yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $coupons->links('partials.pagination') }}
@endsection
