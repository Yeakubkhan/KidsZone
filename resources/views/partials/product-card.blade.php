<article class="product-card">
    <div class="product-media">
        @if($product->discount_percent)
            <span class="discount-badge">-{{ $product->discount_percent }}%</span>
        @endif
        @auth
            @php $inWishlist = auth()->user()->wishlists()->where('product_id', $product->id)->exists(); @endphp
            <form action="{{ route('wishlist.toggle', $product) }}" method="POST">
                @csrf
                <button type="submit" class="wishlist-btn {{ $inWishlist ? 'active' : '' }}" aria-label="Toggle wishlist">
                    <i class="{{ $inWishlist ? 'fa-solid' : 'fa-regular' }} fa-heart"></i>
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="wishlist-btn" aria-label="Login to add to wishlist"><i class="fa-regular fa-heart"></i></a>
        @endauth
        <a href="{{ route('product.show', $product->slug) }}">
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        </a>
        @if(! $product->in_stock)
            <span class="stock-badge">Out of stock</span>
        @elseif($product->stock <= 5)
            <span class="stock-badge">Only {{ $product->stock }} left</span>
        @endif
    </div>
    <div class="product-body">
        @if($product->category)
            <span class="product-cat">{{ $product->category->name }}</span>
        @endif
        <h3 class="product-name"><a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a></h3>
        <div>
            <span class="stars" aria-label="Rated {{ $product->average_rating }} out of 5">
                @for($i = 1; $i <= 5; $i++)
                    <i class="fa-solid fa-star {{ $i <= round($product->average_rating) ? '' : 'muted' }}"></i>
                @endfor
            </span>
            <span class="review-count">({{ $product->reviews_count }})</span>
        </div>
        <div class="price-row">
            <span class="price">৳{{ number_format((float) $product->price) }}</span>
            @if($product->compare_price)
                <span class="compare-price">৳{{ number_format((float) $product->compare_price) }}</span>
            @endif
        </div>
        <form action="{{ route('cart.add', $product) }}" method="POST">
            @csrf
            <button type="submit" class="btn" @disabled(! $product->in_stock)>
                <i class="fa-solid fa-cart-shopping"></i> {{ $product->in_stock ? 'Add to Cart' : 'Out of Stock' }}
            </button>
        </form>
    </div>
</article>
