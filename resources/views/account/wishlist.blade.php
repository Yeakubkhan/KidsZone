@extends('layouts.account')
@section('title', 'My Wishlist')
@section('panel')
    <div class="panel-head"><h1>My wishlist</h1></div>
    @if($products->isEmpty())
        <div class="card empty-state">
            <i class="fa-regular fa-heart"></i><h3>Your wishlist is empty</h3>
            <p>Tap the heart on any product to save it here.</p>
            <a href="{{ route('shop') }}" class="btn">Browse products</a>
        </div>
    @else
        <div class="product-grid" style="grid-template-columns:repeat(3,1fr)">
            @foreach($products as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
        {{ $products->links('partials.pagination') }}
    @endif
@endsection
