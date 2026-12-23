@extends('layouts.app')
@section('title', 'Home')

@section('content')
<div class="container hero-wrap">
    <section class="hero" aria-label="Featured offers">
        @php $slides = \App\Support\ShopSettings::slides(); $promo = \App\Support\ShopSettings::promo(); @endphp
        @foreach($slides as $i => $slide)
            <div class="hero-slide {{ $i === 0 ? 'active' : '' }}">
                <div class="hero-copy">
                    @if($slide['badge'])<span class="badge"><i class="fa-solid fa-circle" style="font-size:7px;vertical-align:middle"></i> {{ $slide['badge'] }}</span>@endif
                    <h1>{{ $slide['title'] }} @if($slide['accent'])<span class="accent">{{ $slide['accent'] }}</span>@endif {{ $slide['title_suffix'] }}</h1>
                    <p>{{ $slide['subtitle'] }}</p>
                    @if($slide['button_text'])<a href="{{ $slide['button_link'] }}" class="btn">{{ $slide['button_text'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
                    <div class="hero-trust">
                        <div><i class="fa-solid fa-truck-fast"></i><span>Fast delivery<br>all over Bangladesh</span></div>
                        <div><i class="fa-solid fa-shield-halved"></i><span>Secure payment<br>100% reliable</span></div>
                        <div><i class="fa-solid fa-headset"></i><span>Customer support<br>7 days a week</span></div>
                    </div>
                </div>
                <div class="hero-media">
                    <img src="{{ $slide['image'] }}" alt="{{ \App\Support\ShopSettings::get('shop_name') }} featured collection">
                    @if($slide['script'])<span class="hero-script">{!! nl2br(e($slide['script'])) !!}</span>@endif
                </div>
            </div>
        @endforeach
        <button class="hero-arrow hero-prev" id="heroPrev" aria-label="Previous slide"><i class="fa-solid fa-chevron-left"></i></button>
        <button class="hero-arrow hero-next" id="heroNext" aria-label="Next slide"><i class="fa-solid fa-chevron-right"></i></button>
        <div class="hero-dots" id="heroDots"></div>
    </section>
</div>

<section class="container section">
    <div class="section-head">
        <div>
            <span class="eyebrow">Our Categories</span>
            <h2>Explore our universes</h2>
        </div>
        <a class="view-all" href="{{ route('shop') }}">View all categories <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="cat-grid">
        @foreach($categories as $category)
            <a class="cat-card" href="{{ route('shop', ['category' => $category->slug]) }}">
                <span class="cat-img"><img src="{{ $category->image_url }}" alt="{{ $category->name }}" loading="lazy"></span>
                <span>{{ $category->name }}</span>
            </a>
        @endforeach
    </div>
</section>

<section class="container section">
    <div class="section-head">
        <div>
            <span class="eyebrow">Featured Products</span>
            <h2>Best sellers</h2>
        </div>
        <a class="view-all" href="{{ route('shop', ['sort' => 'popular']) }}">View all products <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="product-row">
        @forelse($bestSellers as $product)
            @include('partials.product-card', ['product' => $product])
        @empty
            <p>No products yet. Please check back soon.</p>
        @endforelse
    </div>
</section>

<div class="container">
    <section class="promo">
        <div class="promo-copy">
            @if($promo['badge'])<span class="badge">{{ $promo['badge'] }}</span>@endif
            <h2>{{ $promo['title'] }} @if($promo['accent'])<span class="accent">{{ $promo['accent'] }}</span>@endif<br>{{ $promo['title_suffix'] }}</h2>
            <p>{{ $promo['subtitle'] }}</p>
            @if($promo['button_text'])<a href="{{ $promo['button_link'] }}" class="btn">{{ $promo['button_text'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
        </div>
        <div class="promo-media">
            <img src="{{ $promo['image'] }}" alt="Kids playing with toys" loading="lazy">
            @if($promo['script'])<span class="promo-script">{!! nl2br(e($promo['script'])) !!}</span>@endif
        </div>
    </section>

    <div class="trust-row">
        <div class="trust-item"><i class="fa-solid fa-box-open"></i><div><b>Original products</b><small>Quality checked</small></div></div>
        <div class="trust-item"><i class="fa-solid fa-truck-fast"></i><div><b>Fast delivery</b><small>All over Bangladesh</small></div></div>
        <div class="trust-item"><i class="fa-solid fa-shield-halved"></i><div><b>Secure payment</b><small>COD, bKash &amp; Nagad</small></div></div>
        <div class="trust-item"><i class="fa-solid fa-headset"></i><div><b>Customer support</b><small>Always listening</small></div></div>
    </div>
</div>

<section class="container section" style="padding-bottom:10px">
    <div class="section-head">
        <div>
            <span class="eyebrow">Just Landed</span>
            <h2>New arrivals</h2>
        </div>
        <a class="view-all" href="{{ route('shop') }}">Shop all <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="product-row">
        @foreach($newArrivals as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>
</section>
@endsection
