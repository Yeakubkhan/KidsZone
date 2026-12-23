@extends('layouts.app')
@section('title', 'Checkout')

@section('content')
<div class="container">
    <div class="page-head">
        <span class="eyebrow">Checkout</span>
        <h1>Complete your order</h1>
        <p>Cash on delivery available all over Bangladesh. Pay online with bKash, or send money manually via bKash / Nagad and enter the Transaction ID.</p>
    </div>

    <form action="{{ route('checkout.store') }}" method="POST" style="margin-top:28px">
        @csrf
        <div class="cart-layout">
            <div>
                <div class="card" style="margin-bottom:22px">
                    <h3 style="margin-top:0"><i class="fa-solid fa-location-dot" style="color:var(--orange)"></i> Delivery information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_name">Full name *</label>
                            <input class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name', auth()->user()->name) }}" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone *</label>
                            <input class="form-control" id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="01XXXXXXXXX" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" value="{{ old('email', auth()->user()->email) }}">
                    </div>
                    <div class="form-group">
                        <label for="address">Full address *</label>
                        <textarea class="form-control" id="address" name="address" placeholder="House, road, area..." required>{{ old('address', auth()->user()->address) }}</textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City / District *</label>
                            <input class="form-control" id="city" name="city" value="{{ old('city', 'Dhaka') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="area">Area</label>
                            <input class="form-control" id="area" name="area" value="{{ old('area') }}" placeholder="e.g. Dhanmondi">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="area_type">Delivery zone *</label>
                        <select class="form-control" id="area_type" name="area_type"
                                data-subtotal="{{ $subtotal }}" data-discount="{{ $discount }}">
                            <option value="inside_dhaka" @selected(old('area_type') === 'inside_dhaka')>Inside Dhaka - ৳60</option>
                            <option value="outside_dhaka" @selected(old('area_type') === 'outside_dhaka')>Outside Dhaka - ৳120</option>
                        </select>
                        <small style="color:var(--muted)">Free delivery when your order is ৳2,000 or more after discount.</small>
                    </div>
                    <div class="form-group" style="margin-bottom:0">
                        <label for="notes">Order notes</label>
                        <textarea class="form-control" id="notes" name="notes" placeholder="Anything we should know?">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="card">
                    <h3 style="margin-top:0"><i class="fa-solid fa-wallet" style="color:var(--orange)"></i> Payment method</h3>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="cod" @checked(old('payment_method', 'cod') === 'cod')>
                            <span><b>Cash on Delivery</b><small>Pay in cash when you receive your order.</small></span>
                        </label>
                        @if($bkashAvailable ?? false)
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="bkash_gateway" @checked(old('payment_method') === 'bkash_gateway')>
                            <span><b>bKash Online Payment</b>
                                @if($bkashSandbox ?? false)<span class="status status-pending">Demo / Sandbox</span>@endif
                                <small>Pay securely on the bKash page with your bKash PIN. You will be redirected to bKash after placing the order.</small></span>
                        </label>
                        @endif
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="bkash" @checked(old('payment_method') === 'bkash')>
                            <span><b>bKash Manual (Send Money)</b><small>Send money to {{ \App\Support\ShopSettings::get('bkash_number') }}, then enter the Transaction ID below.</small></span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="nagad" @checked(old('payment_method') === 'nagad')>
                            <span><b>Nagad Manual (Send Money)</b><small>Send money to {{ \App\Support\ShopSettings::get('nagad_number') }}, then enter the Transaction ID below.</small></span>
                        </label>
                    </div>
                    <div class="form-group" id="trxWrap" style="margin-top:16px;{{ in_array(old('payment_method'), ['bkash', 'nagad']) ? '' : 'display:none' }}">
                        <label for="transaction_id">Transaction ID (TrxID) *</label>
                        <input class="form-control" id="transaction_id" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="e.g. 9HX7K2LMNP">
                    </div>
                </div>
            </div>

            <aside class="card">
                <h3 style="margin-top:0">Your order</h3>
                @foreach($items as $item)
                    <div style="display:flex;gap:12px;align-items:center;padding:9px 0;border-bottom:1px solid #eef2f7">
                        <img src="{{ $item['product']->image_url }}" alt="{{ $item['product']->name }}" style="width:52px;height:52px;object-fit:cover;border-radius:10px">
                        <div style="flex:1">
                            <b style="font-size:13.5px;display:block;line-height:1.3">{{ $item['product']->name }}</b>
                            <small style="color:var(--muted)">৳{{ number_format((float) $item['product']->price) }} x {{ $item['quantity'] }}</small>
                        </div>
                        <b>৳{{ number_format($item['subtotal']) }}</b>
                    </div>
                @endforeach
                <div class="summary-row" style="margin-top:10px"><span>Subtotal</span><b>৳{{ number_format($subtotal) }}</b></div>
                @if($discount > 0)
                    <div class="summary-row"><span>Discount @if($coupon)({{ $coupon->code }})@endif</span><b style="color:#15803d">-৳{{ number_format($discount) }}</b></div>
                @endif
                <div class="summary-row"><span>Delivery</span><b id="deliveryCharge">৳60</b></div>
                <div class="summary-row total"><span>Total</span><span id="grandTotal">৳{{ number_format($subtotal - $discount + 60) }}</span></div>
                <button type="submit" class="btn btn-block" style="margin-top:16px">
                    <i class="fa-solid fa-bag-shopping"></i> Place order
                </button>
                <a href="{{ route('cart.index') }}" class="btn btn-outline btn-block" style="margin-top:10px">Back to cart</a>
            </aside>
        </div>
    </form>
</div>
@endsection
