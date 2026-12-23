<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ \App\Support\ShopSettings::get('shop_name') }} Admin</title>
    <link rel="icon" href="{{ asset('favion.ico') }}" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('favion.ico') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('favion.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: time() }}">
</head>
<body class="admin-body">
<div class="admin-topbar">
    <div class="container">
        <a href="{{ route('admin.dashboard') }}" class="logo">
            <span class="logo-mark">K</span>
            <span class="logo-text"><b>{{ \App\Support\ShopSettings::get('shop_name') }}</b><small>Admin Panel</small></span>
        </a>
        <span class="spacer"></span>
        <a href="{{ route('home') }}" class="btn btn-outline btn-sm"><i class="fa-solid fa-store"></i> View Store</a>
        <span style="font-weight:600;font-size:14px">{{ auth()->user()->name }}</span>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-navy btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>
</div>

<div class="container">
    @include('partials.flash')
    <div class="panel-layout" style="padding-top:26px">
        <aside class="sidebar">
            <div class="user-box">
                <b>Admin Menu</b>
                <small>{{ auth()->user()->email }}</small>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                <i class="fa-solid fa-box"></i> Products
                <span class="count-pill">{{ \App\Models\Product::count() }}</span></a>
            <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                <i class="fa-solid fa-layer-group"></i> Categories</a>
            <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                <i class="fa-solid fa-bag-shopping"></i> Orders
                <span class="count-pill">{{ \App\Models\Order::where('status', 'pending')->count() }} new</span></a>
            <a href="{{ route('admin.customers') }}" class="{{ request()->routeIs('admin.customers') ? 'active' : '' }}">
                <i class="fa-solid fa-users"></i> Customers</a>
            <a href="{{ route('admin.reviews') }}" class="{{ request()->routeIs('admin.reviews') ? 'active' : '' }}">
                <i class="fa-solid fa-star"></i> Reviews</a>
            <a href="{{ route('admin.coupons.index') }}" class="{{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                <i class="fa-solid fa-ticket"></i> Coupons</a>
            <a href="{{ route('admin.messages.index') }}" class="{{ request()->routeIs('admin.messages.*') ? 'active' : '' }}">
                <i class="fa-solid fa-envelope"></i> Messages
                <span class="count-pill">{{ \App\Models\ContactMessage::where('is_read', false)->count() }}</span></a>
            <a href="{{ route('admin.subscribers') }}" class="{{ request()->routeIs('admin.subscribers') ? 'active' : '' }}">
                <i class="fa-solid fa-newspaper"></i> Subscribers</a>
            <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <i class="fa-solid fa-gear"></i> Settings</a>
        </aside>
        <div>
            @yield('panel')
        </div>
    </div>
</div>
<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) ?: time() }}"></script>
</body>
</html>
