@extends('layouts.app')
@section('title', 'Cart')

@section('content')
<div class="container">
    <div class="page-head">
        <span class="eyebrow">Your Cart</span>
        <h1>Shopping cart</h1>
    </div>

    @if($items->isEmpty())
        <div class="card empty-state" style="margin:28px 0">
            <i class="fa-solid fa-cart-shopping"></i>
            <h3>Your cart is empty</h3>
            <p>Add some toys, clothes or books for your little one.</p>
            <a href="{{ route('shop') }}" class="btn">Start shopping</a>
        </div>
    @else
        <div class="cart-layout" style="margin-top:28px">
            <div class="card">
                <form action="{{ route('cart.update') }}" method="POST">
                    @csrf
                    @foreach($items as $item)
                        <div class="cart-item">
                            <a href="{{ route('product.show', $item['product']->slug) }}">
                                <img src="{{ $item['product']->image_url }}" alt="{{ $item['product']->name }}">
                            </a>
                            <div>
                                <h4><a href="{{ route('product.show', $item['product']->slug) }}">{{ $item['product']->name }}</a></h4>
                                <span class="unit">৳{{ number_format((float) $item['product']->price) }} each
                                    @if($item['product']->category) | {{ $item['product']->category->name }} @endif
                                </span>
                                <div style="margin-top:10px;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                                    <span class="qty-box">
                                        <button type="button" data-qty-minus aria-label="Decrease">-</button>
                                        <input type="number" name="quantities[{{ $item['product']->id }}]" value="{{ $item['quantity'] }}" min="0" max="{{ $item['product']->stock }}" aria-label="Quantity">
                                        <button type="button" data-qty-plus aria-label="Increase">+</button>
                                    </span>
                                    <span style="font-weight:800">৳{{ number_format($item['subtotal']) }}</span>
                                </div>
                            </div>
                            <div>
                                <button type="submit" form="remove-{{ $item['product']->id }}" class="btn btn-outline btn-sm" aria-label="Remove item">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                    <div style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap">
                        <button type="submit" class="btn btn-outline"><i class="fa-solid fa-rotate"></i> Update cart</button>
                        <a href="{{ route('shop') }}" class="btn btn-outline">Continue shopping</a>
                    </div>
                </form>
                @foreach($items as $item)
                    <form id="remove-{{ $item['product']->id }}" action="{{ route('cart.remove', $item['product']) }}" method="POST">@csrf</form>
                @endforeach
                <form action="{{ route('cart.clear') }}" method="POST" style="margin-top:12px" data-confirm="Clear the whole cart?">
                    @csrf
                    <button type="submit" style="background:none;border:0;color:#e11d48;cursor:pointer;font-weight:600;padding:0">
                        <i class="fa-solid fa-trash"></i> Clear cart
                    </button>
                </form>
            </div>

            <aside class="card">
                <h3 style="margin-top:0">Order summary</h3>
                @if($coupon)
                    <div class="flash flash-success" style="margin:0 0 8px">
                        <i class="fa-solid fa-ticket"></i> Coupon {{ $coupon->code }} applied
                        <form action="{{ route('cart.coupon.remove') }}" method="POST" style="margin-left:auto">
                            @csrf
                            <button type="submit" style="background:none;border:0;cursor:pointer;color:inherit" aria-label="Remove coupon"><i class="fa-solid fa-xmark"></i></button>
                        </form>
                    </div>
                @else
                    <form class="coupon-form" action="{{ route('cart.coupon') }}" method="POST">
                        @csrf
                        <input class="form-control" type="text" name="code" placeholder="Coupon code (try KIDS10)" aria-label="Coupon code">
                        <button class="btn btn-navy" type="submit">Apply</button>
                    </form>
                @endif
                <div class="summary-row"><span>Subtotal</span><b>৳{{ number_format($subtotal) }}</b></div>
                @if($discount > 0)
                    <div class="summary-row"><span>Discount</span><b style="color:#15803d">-৳{{ number_format($discount) }}</b></div>
                @endif
                <div class="summary-row"><span>Delivery (inside Dhaka)</span>
                    @if($delivery === 0.0)<b class="free">FREE</b>@else<b>৳{{ number_format($delivery) }}</b>@endif
                </div>
                <p style="font-size:12px;color:var(--muted);margin:4px 0">Free delivery on orders of ৳2,000 or more. Outside Dhaka delivery is ৳120, selected at checkout.</p>
                <div class="summary-row total"><span>Total</span><span>৳{{ number_format($total) }}</span></div>
                <a href="{{ route('checkout.index') }}" class="btn btn-block" style="margin-top:14px">
                    Proceed to checkout <i class="fa-solid fa-arrow-right"></i>
                </a>
            </aside>
        </div>
    @endif
</div>
@endsection
