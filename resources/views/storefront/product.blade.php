@extends('layouts.app')
@section('title', $product->name)
@section('meta_description', $product->short_description)

@section('content')
<div class="container">
    <p style="color:var(--muted);font-size:13px;margin:22px 0 0">
        <a href="{{ route('home') }}">Home</a> / <a href="{{ route('shop') }}">Shop</a>
        @if($product->category)
            / <a href="{{ route('shop', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a>
        @endif
        / <span style="color:var(--navy);font-weight:600">{{ $product->name }}</span>
    </p>

    <div class="product-detail">
        <div class="product-gallery">
            @if($product->discount_percent)
                <span class="discount-badge" style="font-size:13px;padding:5px 13px">-{{ $product->discount_percent }}%</span>
            @endif
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
        </div>

        <div>
            @if($product->category)<span class="product-cat">{{ $product->category->name }}</span>@endif
            <h1 style="font-size:32px;margin:6px 0 8px;letter-spacing:-.5px">{{ $product->name }}</h1>
            <div>
                <span class="stars">
                    @for($i = 1; $i <= 5; $i++)
                        <i class="fa-solid fa-star {{ $i <= round($product->average_rating) ? '' : 'muted' }}"></i>
                    @endfor
                </span>
                <span class="review-count">{{ $product->average_rating }} ({{ $product->reviews_count }} reviews)</span>
                <span class="review-count">| {{ $product->sold_count }} sold</span>
            </div>

            <div class="detail-price">
                <span class="price">৳{{ number_format((float) $product->price) }}</span>
                @if($product->compare_price)
                    <span class="compare-price" style="font-size:17px">৳{{ number_format((float) $product->compare_price) }}</span>
                    <span class="badge">Save ৳{{ number_format((float) $product->compare_price - (float) $product->price) }}</span>
                @endif
            </div>

            <p style="color:#42566e">{{ $product->short_description }}</p>

            <div class="detail-meta">
                <div><b>Availability</b>{{ $product->in_stock ? 'In stock ('.$product->stock.' available)' : 'Out of stock' }}</div>
                <div><b>Age group</b>{{ $product->age_group ?? 'All ages' }}</div>
                <div><b>Brand</b>{{ $product->brand ?? 'KidsZone' }}</div>
                <div><b>SKU</b>{{ $product->sku ?? '-' }}</div>
            </div>

            <form action="{{ route('cart.add', $product) }}" method="POST" class="buy-row">
                @csrf
                <span class="qty-box">
                    <button type="button" data-qty-minus aria-label="Decrease quantity">-</button>
                    <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $product->stock) }}" aria-label="Quantity">
                    <button type="button" data-qty-plus aria-label="Increase quantity">+</button>
                </span>
                <button type="submit" class="btn" @disabled(! $product->in_stock)>
                    <i class="fa-solid fa-cart-shopping"></i> Add to Cart
                </button>
                <button type="submit" name="redirect" value="checkout" class="btn btn-navy" @disabled(! $product->in_stock)>
                    Buy Now
                </button>
            </form>

            @auth
                @php $inWishlist = auth()->user()->wishlists()->where('product_id', $product->id)->exists(); @endphp
                <form action="{{ route('wishlist.toggle', $product) }}" method="POST" style="margin-top:14px">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm">
                        <i class="{{ $inWishlist ? 'fa-solid' : 'fa-regular' }} fa-heart" style="color:#e11d48"></i>
                        {{ $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' }}
                    </button>
                </form>
            @endauth

            <div class="trust-row" style="grid-template-columns:1fr 1fr;margin-top:26px;padding:18px">
                <div class="trust-item"><i class="fa-solid fa-truck-fast"></i><div><b>Fast delivery</b><small>Inside Dhaka ৳60, outside ৳120</small></div></div>
                <div class="trust-item"><i class="fa-solid fa-money-bill-wave"></i><div><b>Easy payment</b><small>COD, bKash &amp; Nagad</small></div></div>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="section-head"><div><span class="eyebrow">Details</span><h2>Product description</h2></div></div>
        <div class="card"><p style="margin:0;color:#42566e">{{ $product->description }}</p></div>
    </section>

    <section class="section">
        <div class="section-head"><div><span class="eyebrow">Reviews</span><h2>Customer reviews</h2></div></div>
        <div class="panel-grid">
            <div class="card">
                @forelse($product->reviews->sortByDesc('created_at') as $review)
                    <div class="review-item">
                        <span class="who">{{ $review->user->name }}</span>
                        <span class="stars" style="margin-left:8px">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star {{ $i <= $review->rating ? '' : 'muted' }}"></i>
                            @endfor
                        </span>
                        <div class="when">{{ $review->created_at->format('d M Y') }}</div>
                        <p style="margin:6px 0 0;color:#42566e">{{ $review->comment }}</p>
                    </div>
                @empty
                    <p style="color:var(--muted)">No reviews yet. Be the first to review this product.</p>
                @endforelse
            </div>
            <div class="card">
                <h3 style="margin-top:0">Write a review</h3>
                @auth
                    <form action="{{ route('review.store', $product) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Your rating</label>
                            <div class="rating-input">
                                @for($i = 5; $i >= 1; $i--)
                                    <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" @checked($i === 5)>
                                    <label for="star{{ $i }}" aria-label="{{ $i }} stars"><i class="fa-solid fa-star"></i></label>
                                @endfor
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="comment">Comment</label>
                            <textarea class="form-control" id="comment" name="comment" placeholder="How was the product?">{{ old('comment') }}</textarea>
                        </div>
                        <button class="btn btn-block" type="submit">Submit review</button>
                    </form>
                @else
                    <p style="color:var(--muted)">Please log in to write a review.</p>
                    <a href="{{ route('login') }}" class="btn btn-block">Login</a>
                @endauth
            </div>
        </div>
    </section>

    @if($related->isNotEmpty())
        <section class="section" style="padding-bottom:10px">
            <div class="section-head"><div><span class="eyebrow">You may also like</span><h2>Related products</h2></div></div>
            <div class="product-row">
                @foreach($related as $relatedProduct)
                    @include('partials.product-card', ['product' => $relatedProduct])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
