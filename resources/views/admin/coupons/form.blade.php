@extends('layouts.admin')
@section('title', $coupon->exists ? 'Edit coupon' : 'Add coupon')
@section('panel')
    <div class="panel-head"><h1>{{ $coupon->exists ? 'Edit coupon' : 'Add coupon' }}</h1>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline btn-sm">Back to coupons</a></div>
    <form class="card" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" method="POST">
        @csrf
        @if($coupon->exists) @method('PUT') @endif
        <div class="form-row">
            <div class="form-group"><label for="code">Coupon code *</label>
                <input class="form-control" id="code" name="code" value="{{ old('code', $coupon->code) }}" style="text-transform:uppercase" required></div>
            <div class="form-group"><label for="type">Type *</label>
                <select class="form-control" id="type" name="type">
                    <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percent (%)</option>
                    <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed amount (৳)</option>
                </select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="value">Value *</label>
                <input class="form-control" type="number" step="0.01" min="0" id="value" name="value" value="{{ old('value', $coupon->value) }}" required></div>
            <div class="form-group"><label for="min_order">Minimum order (৳)</label>
                <input class="form-control" type="number" step="0.01" min="0" id="min_order" name="min_order" value="{{ old('min_order', $coupon->min_order) }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="max_discount">Max discount (৳, percent only)</label>
                <input class="form-control" type="number" step="0.01" min="0" id="max_discount" name="max_discount" value="{{ old('max_discount', $coupon->max_discount) }}"></div>
            <div class="form-group"><label for="usage_limit">Usage limit</label>
                <input class="form-control" type="number" min="1" id="usage_limit" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="expires_at">Expires at</label>
                <input class="form-control" type="date" id="expires_at" name="expires_at"
                       value="{{ old('expires_at', $coupon->expires_at ? $coupon->expires_at->format('Y-m-d') : '') }}"></div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:12px">
                <label class="checkbox-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))> Active</label>
            </div>
        </div>
        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ $coupon->exists ? 'Update coupon' : 'Create coupon' }}</button>
    </form>
@endsection
