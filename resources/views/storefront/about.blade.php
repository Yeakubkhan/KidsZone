@extends('layouts.app')
@section('title', 'About Us')
@section('content')
<div class="container">
    <div class="page-head"><span class="eyebrow">About KidsZone</span>
        <h1>Happy kids, happy shopping</h1>
        <p>KidsZone is a Bangladesh-based online shop for toys, baby care, kids fashion, shoes, school essentials and books. We hand-pick every product for safety, comfort and value, so parents can shop with confidence.</p>
    </div>
    <div class="promo" style="margin-top:34px">
        <div class="promo-copy">
            <span class="badge">Our Promise</span>
            <h2>Quality checked, <span class="accent">parent approved</span></h2>
            <p>Every item is checked before dispatch. Cash on delivery, bKash and Nagad payment, fast delivery inside and outside Dhaka, and friendly support 7 days a week.</p>
            <a href="{{ route('shop') }}" class="btn">Start shopping <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="promo-media">
            <img src="https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?auto=format&fit=crop&w=1200&q=80" alt="Children playing with toys">
            <span class="promo-script">Play &amp;<br>Grow</span>
        </div>
    </div>
    <div class="trust-row">
        <div class="trust-item"><i class="fa-solid fa-box-open"></i><div><b>Original products</b><small>Quality checked</small></div></div>
        <div class="trust-item"><i class="fa-solid fa-truck-fast"></i><div><b>Fast delivery</b><small>All over Bangladesh</small></div></div>
        <div class="trust-item"><i class="fa-solid fa-shield-halved"></i><div><b>Secure payment</b><small>COD, bKash &amp; Nagad</small></div></div>
        <div class="trust-item"><i class="fa-solid fa-headset"></i><div><b>Customer support</b><small>Always listening</small></div></div>
    </div>
</div>
@endsection
