@extends('layouts.admin')
@section('title', 'Products')
@section('panel')
    <div class="panel-head"><h1>Products</h1>
        <a href="{{ route('admin.products.create') }}" class="btn btn-sm"><i class="fa-solid fa-plus"></i> Add product</a></div>
    <form class="toolbar" action="{{ route('admin.products.index') }}" method="GET">
        <input class="form-control grow" type="search" name="search" value="{{ request('search') }}" placeholder="Search by name or SKU...">
        <select class="form-control" name="category_id" style="max-width:220px">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-navy" type="submit">Filter</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Sold</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($products as $product)
            <tr>
                <td><div style="display:flex;gap:12px;align-items:center">
                    <img class="thumb" src="{{ $product->image_url }}" alt="{{ $product->name }}">
                    <div><b>{{ $product->name }}</b><br><small style="color:var(--muted)">{{ $product->sku }} @if($product->is_featured) | Featured @endif</small></div>
                </div></td>
                <td>{{ $product->category->name ?? '-' }}</td>
                <td>৳{{ number_format((float) $product->price) }}
                    @if($product->compare_price)<br><small class="compare-price">৳{{ number_format((float) $product->compare_price) }}</small>@endif</td>
                <td>{{ $product->stock }}</td>
                <td>{{ $product->sold_count }}</td>
                <td><span class="status {{ $product->is_active ? 'status-delivered' : 'status-cancelled' }}">{{ $product->is_active ? 'Active' : 'Hidden' }}</span></td>
                <td><div class="action-btns">
                    <a href="{{ route('product.show', $product->slug) }}" title="View on store" target="_blank"><i class="fa-regular fa-eye"></i></a>
                    <a href="{{ route('admin.products.edit', $product) }}" title="Edit"><i class="fa-solid fa-pen"></i></a>
                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST" data-confirm="Delete this product?">
                        @csrf @method('DELETE')
                        <button type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="7" style="color:var(--muted)">No products found.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $products->links('partials.pagination') }}
@endsection
