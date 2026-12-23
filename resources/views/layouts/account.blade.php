@extends('layouts.app')

@section('content')
<div class="container">
    <div class="panel-layout">
        <aside class="sidebar">
            <div class="user-box">
                <b>{{ auth()->user()->name }}</b>
                <small>{{ auth()->user()->email }}</small>
            </div>
            <a href="{{ route('account.dashboard') }}" class="{{ request()->routeIs('account.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>
            <a href="{{ route('account.orders') }}" class="{{ request()->routeIs('account.orders*') ? 'active' : '' }}">
                <i class="fa-solid fa-box"></i> My Orders
                <span class="count-pill">{{ auth()->user()->orders()->count() }}</span>
            </a>
            <a href="{{ route('account.wishlist') }}" class="{{ request()->routeIs('account.wishlist') ? 'active' : '' }}">
                <i class="fa-regular fa-heart"></i> Wishlist
                <span class="count-pill">{{ auth()->user()->wishlists()->count() }}</span>
            </a>
            <a href="{{ route('account.profile') }}" class="{{ request()->routeIs('account.profile') ? 'active' : '' }}">
                <i class="fa-regular fa-user"></i> Profile
            </a>
            <a href="{{ route('shop') }}"><i class="fa-solid fa-bag-shopping"></i> Continue Shopping</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-screwdriver-wrench"></i> Admin Panel</a>
            @endif
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" style="display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:11px;font-weight:500;font-size:14.5px;width:100%;text-align:left;background:none;border:0;color:inherit;cursor:pointer;font-family:inherit">
                    <i class="fa-solid fa-right-from-bracket" style="width:18px;text-align:center"></i> Logout
                </button>
            </form>
        </aside>
        <div>
            @yield('panel')
        </div>
    </div>
</div>
@endsection
