@extends('layouts.app')
@section('title', 'Contact')
@section('content')
<div class="container">
    <div class="page-head"><span class="eyebrow">Contact</span>
        <h1>We would love to hear from you</h1>
        <p>Questions about an order, a product or delivery? Send us a message or call the hotline.</p>
    </div>
    <div class="panel-grid" style="margin-top:30px">
        <form class="card" action="{{ route('contact.store') }}" method="POST">
            @csrf
            <div class="form-row">
                <div class="form-group"><label for="name">Your name *</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required></div>
                <div class="form-group"><label for="email">Email *</label>
                    <input class="form-control" type="email" id="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="phone">Phone</label>
                    <input class="form-control" id="phone" name="phone" value="{{ old('phone') }}"></div>
                <div class="form-group"><label for="subject">Subject</label>
                    <input class="form-control" id="subject" name="subject" value="{{ old('subject') }}"></div>
            </div>
            <div class="form-group"><label for="message">Message *</label>
                <textarea class="form-control" id="message" name="message" required>{{ old('message') }}</textarea></div>
            <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Send message</button>
        </form>
        <div class="card">
            <h3 style="margin-top:0">Contact information</h3>
            <dl class="kv">
                <dt><i class="fa-solid fa-phone"></i> Hotline</dt><dd>{{ \App\Support\ShopSettings::get('hotline') }} (9am - 9pm)</dd>
                <dt><i class="fa-solid fa-envelope"></i> Email</dt><dd>{{ \App\Support\ShopSettings::get('contact_email') }}</dd>
                <dt><i class="fa-solid fa-location-dot"></i> Address</dt><dd>{{ \App\Support\ShopSettings::get('contact_address') }}</dd>
                <dt><i class="fa-solid fa-truck-fast"></i> Delivery</dt><dd>Inside Dhaka ৳60, outside Dhaka ৳120. Free over ৳2,000.</dd>
            </dl>
        </div>
    </div>
</div>
@endsection
