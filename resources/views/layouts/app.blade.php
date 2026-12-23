<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $shopName = \App\Support\ShopSettings::get('shop_name') ?: 'KidsZone';
        $shopTagline = \App\Support\ShopSettings::get('shop_tagline');
        $defaultTitle = $shopTagline ? $shopName.' | '.$shopTagline : $shopName;
    @endphp
    <title>@hasSection('full_title')@yield('full_title')@elseif($__env->hasSection('title'))@yield('title') - {{ $shopName }}@else{{ $defaultTitle }}@endif</title>
    <link rel="icon" href="{{ asset('favion.ico') }}" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('favion.ico') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('favion.ico') }}">
    <meta name="description" content="@yield('meta_description', $shopName.' - toys, baby care, kids fashion, shoes, school essentials and books delivered anywhere in Bangladesh.')">
    @stack('meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Caveat:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: time() }}">
</head>
<body>
<div class="topbar">
    <div class="container">
        <span><i class="fa-solid fa-truck-fast"></i> Free delivery on orders over ৳2,000</span>
        <span class="hide-sm">
            <a href="{{ route('track') }}"><i class="fa-solid fa-box"></i> Track Order</a>
            &nbsp;|&nbsp; <i class="fa-solid fa-phone"></i> Hotline: {{ \App\Support\ShopSettings::get('hotline') }}
        </span>
    </div>
</div>

<header class="site-header">
    <div class="header-inner">
        <a href="{{ route('home') }}" class="logo" aria-label="{{ $shopName }} home">
            @if(\App\Support\ShopSettings::logoUrl())
                <img class="logo-img" src="{{ \App\Support\ShopSettings::logoUrl() }}" alt="{{ $shopName }} logo">
            @else
                <span class="logo-mark">{{ strtoupper(substr($shopName, 0, 1)) }}</span>
            @endif
            <span class="logo-text"><b>{{ $shopName }}</b><small>{{ $shopTagline }}</small></span>
        </a>

        @php
            $navCategories = \App\Models\Category::active()
                ->withCount(['products' => fn ($q) => $q->active()])
                ->orderBy('sort_order')->get();
            $currentCategory = request('category');
        @endphp
        <nav class="main-nav" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
            <a href="{{ route('shop') }}" class="{{ request()->routeIs('shop') ? 'active' : '' }}">Shop</a>
            <span class="nav-dropdown" data-nav-dropdown>
                <button type="button" class="nav-dropdown-toggle {{ $currentCategory ? 'active' : '' }}"
                        aria-haspopup="true" aria-expanded="false" data-nav-dropdown-toggle>
                    Categories <i class="fa-solid fa-chevron-down nav-chevron" aria-hidden="true"></i>
                </button>
                <span class="nav-dropdown-menu" role="menu">
                    <span class="nav-dropdown-card">
                        <a href="{{ route('shop') }}" role="menuitem" class="{{ request()->routeIs('shop') && ! $currentCategory ? 'active' : '' }}">
                            <span><i class="fa-solid fa-layer-group"></i> All Categories</span>
                        </a>
                        @foreach($navCategories as $navCategory)
                            <a href="{{ route('shop', ['category' => $navCategory->slug]) }}" role="menuitem"
                               class="{{ $currentCategory === $navCategory->slug ? 'active' : '' }}">
                                <span><i class="fa-solid fa-tag"></i> {{ $navCategory->name }}</span>
                                <span class="nav-count">{{ $navCategory->products_count }}</span>
                            </a>
                        @endforeach
                    </span>
                </span>
            </span>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">About</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact</a>
        </nav>

        <form class="header-search" action="{{ route('shop') }}" method="GET" role="search">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search a product..." aria-label="Search products">
            <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>

        <div class="header-icons">
            @auth
                <a class="icon-btn" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}" aria-label="My account" title="{{ auth()->user()->name }}">
                    <i class="fa-regular fa-user"></i>
                </a>
                <a class="icon-btn" href="{{ route('wishlist.index') }}" aria-label="Wishlist">
                    <i class="fa-regular fa-heart"></i>
                    @if(auth()->user()->wishlists()->count() > 0)
                        <span class="icon-count">{{ auth()->user()->wishlists()->count() }}</span>
                    @endif
                </a>
            @else
                <a class="icon-btn" href="{{ route('login') }}" aria-label="Login"><i class="fa-regular fa-user"></i></a>
                <a class="icon-btn" href="{{ route('login') }}" aria-label="Wishlist"><i class="fa-regular fa-heart"></i></a>
            @endauth
            <a class="icon-btn" href="{{ route('cart.index') }}" aria-label="Cart">
                <i class="fa-solid fa-cart-shopping"></i>
                @if(\App\Support\Cart::count() > 0)
                    <span class="icon-count">{{ \App\Support\Cart::count() }}</span>
                @endif
            </a>
            <button class="icon-btn hamburger" id="hamburger" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
        </div>
    </div>
    <nav class="mobile-nav" id="mobileNav" aria-label="Mobile navigation">
        <form class="mobile-search" action="{{ route('shop') }}" method="GET">
            <input type="search" name="search" placeholder="Search a product..." aria-label="Search products">
            <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ route('shop') }}">Shop</a>
        <button type="button" class="mobile-submenu-toggle" aria-expanded="false" data-mobile-submenu-toggle>
            Categories <i class="fa-solid fa-chevron-down nav-chevron" aria-hidden="true"></i>
        </button>
        <div class="mobile-submenu" data-mobile-submenu>
            <a href="{{ route('shop') }}">All Categories</a>
            @foreach($navCategories as $navCategory)
                <a href="{{ route('shop', ['category' => $navCategory->slug]) }}"
                   class="{{ $currentCategory === $navCategory->slug ? 'active' : '' }}">
                    {{ $navCategory->name }} <span class="nav-count">{{ $navCategory->products_count }}</span>
                </a>
            @endforeach
        </div>
        <a href="{{ route('about') }}">About</a>
        <a href="{{ route('contact') }}">Contact</a>
        <a href="{{ route('track') }}">Track Order</a>
        @auth
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}">My Account</a>
        @else
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}">Register</a>
        @endauth
    </nav>
</header>

<main>
    <div class="container">
        @include('partials.flash')
    </div>
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-logo">
            <a href="{{ route('home') }}" class="logo">
                @if(\App\Support\ShopSettings::logoUrl())
                    <img class="logo-img" src="{{ \App\Support\ShopSettings::logoUrl() }}" alt="{{ $shopName }} logo">
                @else
                    <span class="logo-mark">{{ strtoupper(substr($shopName, 0, 1)) }}</span>
                @endif
                <span class="logo-text"><b>{{ $shopName }}</b><small style="color:#93a9c4">{{ $shopTagline }}</small></span>
            </a>
            <p class="footer-about">{{ \App\Support\ShopSettings::get('footer_about') }}</p>
        </div>
        <div>
            <h4>Useful Links</h4>
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('shop') }}">Shop</a>
            <a href="{{ route('about') }}">About</a>
            <a href="{{ route('contact') }}">Contact</a>
            <a href="{{ route('track') }}">Track Order</a>
        </div>
        <div>
            <h4>Follow Us</h4>
            <div class="socials">
                <a href="{{ \App\Support\ShopSettings::get('facebook_url') }}" aria-label="Facebook" @if(\App\Support\ShopSettings::get('facebook_url') !== '#') target="_blank" rel="noopener" @endif><i class="fa-brands fa-facebook-f"></i></a>
                <a href="{{ \App\Support\ShopSettings::get('instagram_url') }}" aria-label="Instagram" @if(\App\Support\ShopSettings::get('instagram_url') !== '#') target="_blank" rel="noopener" @endif><i class="fa-brands fa-instagram"></i></a>
                <a href="{{ \App\Support\ShopSettings::get('tiktok_url') }}" aria-label="TikTok" @if(\App\Support\ShopSettings::get('tiktok_url') !== '#') target="_blank" rel="noopener" @endif><i class="fa-brands fa-tiktok"></i></a>
                <a href="{{ \App\Support\ShopSettings::get('youtube_url') }}" aria-label="YouTube" @if(\App\Support\ShopSettings::get('youtube_url') !== '#') target="_blank" rel="noopener" @endif><i class="fa-brands fa-youtube"></i></a>
            </div>
            <h4 style="margin-top:26px">Contact</h4>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) \App\Support\ShopSettings::get('hotline')) }}"><i class="fa-solid fa-phone"></i> {{ \App\Support\ShopSettings::get('hotline') }}</a>
            <a href="mailto:{{ \App\Support\ShopSettings::get('contact_email') }}"><i class="fa-solid fa-envelope"></i> {{ \App\Support\ShopSettings::get('contact_email') }}</a>
            <a href="{{ route('contact') }}"><i class="fa-solid fa-location-dot"></i> {{ \App\Support\ShopSettings::get('contact_address') }}</a>
        </div>
        <div>
            <h4>Newsletter</h4>
            <p style="font-size:13.5px;margin:0 0 12px">Receive our exclusive offers and new arrivals!</p>
            <form class="newsletter-form" action="{{ route('newsletter.store') }}" method="POST">
                @csrf
                <input type="email" name="email" placeholder="Your email address" required aria-label="Email address">
                <button type="submit" aria-label="Subscribe"><i class="fa-solid fa-arrow-right"></i></button>
            </form>
            <p style="font-size:12px;color:#93a9c4">Use coupon <b style="color:#ffb020">KIDS10</b> for 10% off your first order.</p>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; {{ date('Y') }} {{ $shopName }}. All rights reserved.</span>
        <span>
            <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
            <a href="{{ route('privacy') }}">Privacy Policy</a>
        </span>
    </div>
</footer>

<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) ?: time() }}"></script>
@stack('scripts')
</body>
</html>
