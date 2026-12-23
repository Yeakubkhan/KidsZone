@extends('layouts.app')
@php
    $shopPageTitle = 'Shop';
    if (request()->filled('search')) {
        $shopPageTitle = 'Search: '.request('search');
    } elseif (request()->filled('category')) {
        $shopPageTitle = optional($categories->firstWhere('slug', request('category')))->name ?? 'Shop';
    }
@endphp
@section('title', $shopPageTitle)

@section('content')
<div class="container">
    <div class="page-head">
        <span class="eyebrow">KidsZone Shop</span>
        <h1>{{ request('search') ? 'Results for "'.request('search').'"' : 'Shop all products' }}</h1>
        <p>Toys, baby care, fashion, shoes, school essentials and books - quality checked for your little ones.</p>
    </div>

    <div class="shop-layout" style="margin-top:28px">
        <aside class="card filter-card">
            <h3>Categories</h3>
            <ul class="filter-list">
                <li><a href="{{ route('shop', request()->except('category', 'page')) }}" class="{{ ! request('category') ? 'active' : '' }}">All products</a></li>
                @foreach($categories as $category)
                    <li>
                        <a href="{{ route('shop', array_merge(request()->except('page'), ['category' => $category->slug])) }}"
                           class="{{ request('category') === $category->slug ? 'active' : '' }}">
                            {{ $category->name }} <span class="count">{{ $category->products_count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <h3>Filter</h3>
            <form action="{{ route('shop') }}" method="GET">
                @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                @if(request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
                <div class="form-group">
                    <label for="age_group">Age group</label>
                    <select class="form-control" id="age_group" name="age_group">
                        <option value="">All ages</option>
                        @foreach($ageGroups as $age)
                            <option value="{{ $age }}" @selected(request('age_group') === $age)>{{ $age }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="min_price">Min price (৳)</label>
                        <input class="form-control" type="number" min="0" id="min_price" name="min_price" value="{{ request('min_price') }}">
                    </div>
                    <div class="form-group">
                        <label for="max_price">Max price (৳)</label>
                        <input class="form-control" type="number" min="0" id="max_price" name="max_price" value="{{ request('max_price') }}">
                    </div>
                </div>
                <button class="btn btn-block" type="submit">Apply filters</button>
                <a href="{{ route('shop') }}" class="btn btn-outline btn-block" style="margin-top:10px">Clear all</a>
            </form>
        </aside>

        <div>
            <div class="shop-toolbar">
                <span class="result-count">{{ $products->total() }} product(s) found</span>
                <form action="{{ route('shop') }}" method="GET">
                    @foreach(request()->except('sort', 'page') as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <label for="sort" style="font-weight:600;font-size:13.5px">Sort by</label>
                    <select id="sort" name="sort" onchange="this.form.submit()">
                        <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest</option>
                        <option value="popular" @selected(request('sort') === 'popular')>Best selling</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option>
                        <option value="rating" @selected(request('sort') === 'rating')>Highest rated</option>
                    </select>
                </form>
            </div>

            @if($products->isEmpty())
                <div class="card empty-state">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <h3>No products found</h3>
                    <p>Try a different search or category.</p>
                    <a href="{{ route('shop') }}" class="btn">Browse all products</a>
                </div>
            @else
                <div class="product-grid">
                    @foreach($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
                {{ $products->links('partials.pagination') }}
            @endif
        </div>
    </div>
</div>
@endsection
