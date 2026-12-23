@extends('layouts.app')
@section('title', 'Home')

@section('content')
<div class="container hero-wrap">
    <section class="hero" aria-label="Featured offers">
        @php
            $slides = [
                [
                    'badge' => 'New Arrival',
                    'title' => 'Play, learn &amp; <span class="accent">grow happy</span> every day',
                    'text' => 'Discover our new collection of safe, colourful toys and essentials made for little hands and big imaginations.',
                    'cta' => 'Discover the collection',
                    'link' => route('shop'),
                    'image' => 'https://images.unsplash.com/photo-1472162072942-cd5147eb3902?auto=format&fit=crop&w=1200&q=80',
                    'script' => 'Feel<br>the joy',
                ],
                [
                    'badge' => 'Back to School',
                    'title' => 'School days made <span class="accent">bright &amp; easy</span>',
                    'text' => 'Backpacks, books and learning kits your child will love - ready for a great school year.',
                    'cta' => 'Shop school essentials',
                    'link' => route('shop', ['category' => 'school-bags']),
                    'image' => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=1200&q=80',
                    'script' => 'Ready<br>to learn',
                ],
                [
                    'badge' => 'Baby Care',
                    'title' => 'Gentle care for your <span class="accent">little one</span>',
                    'text' => 'Soft fabrics, safe feeding gear and newborn essentials trusted by parents across Bangladesh.',
                    'cta' => 'Shop baby care',
                    'link' => route('shop', ['category' => 'baby-care']),
                    'image' => 'https://images.unsplash.com/photo-1519689680058-324335c77eba?auto=format&fit=crop&w=1200&q=80',
                    'script' => 'Soft &amp;<br>safe',
                ],
            ];
        @endphp
        @foreach($slides as $i => $slide)
            <div class="hero-slide {{ $i === 0 ? 'active' : '' }}">
                <div class="hero-copy">
                    <span class="badge"><i class="fa-solid fa-circle" style="font-size:7px;vertical-align:middle"></i> {{ $slide['badge'] }}</span>
                    <h1>{!! $slide['title'] !!}</h1>
                    <p>{{ $slide['text'] }}</p>
                    <a href="{{ $slide['link'] }}" class="btn">{{ $slide['cta'] }} <i class="fa-solid fa-arrow-right"></i></a>
                    <div class="hero-trust">
                        <div><i class="fa-solid fa-truck-fast"></i><span>Fast delivery<br>all over Bangladesh</span></div>
                        <div><i class="fa-solid fa-shield-halved"></i><span>Secure payment<br>100% reliable</span></div>
                        <div><i class="fa-solid fa-headset"></i><span>Customer support<br>7 days a week</span></div>
                    </div>
                </div>
                <div class="hero-media">
                    <img src="{{ $slide['image'] }}" alt="KidsZone featured collection">
                    <span class="hero-script">{!! $slide['script'] !!}</span>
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
            <span class="badge">Special Offer</span>
            <h2>Up to <span class="accent">-30%</span><br>on a selection of products</h2>
            <p>Equip your little ones with the best brands and take advantage of our limited-time offers. Extra 10% off with coupon KIDS10.</p>
            <a href="{{ route('shop') }}" class="btn">See the offer <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="promo-media">
            <img src="https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=1200&q=80" alt="Kids playing with toys" loading="lazy">
            <span class="promo-script">Play &amp;<br>Style</span>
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
