@extends('layouts.app')
@section('title', 'Wishlist')
@section('content')
<div class="container">
    <div class="page-head"><span class="eyebrow">Wishlist</span><h1>My wishlist</h1></div>
    @if($products->isEmpty())
        <div class="card empty-state" style="margin-top:28px">
            <i class="fa-regular fa-heart"></i><h3>Your wishlist is empty</h3>
            <p>Tap the heart on any product to save it here.</p>
            <a href="{{ route('shop') }}" class="btn">Browse products</a>
        </div>
    @else
        <div class="product-grid" style="margin-top:28px">
            @foreach($products as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
        {{ $products->links('partials.pagination') }}
    @endif
</div>
@endsection
