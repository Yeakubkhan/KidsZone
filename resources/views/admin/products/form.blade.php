@extends('layouts.admin')
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('panel')
    <div class="panel-head"><h1>{{ $product->exists ? 'Edit product' : 'Add product' }}</h1>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline btn-sm">Back to products</a></div>
    <form class="card" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
          method="POST" enctype="multipart/form-data">
        @csrf
        @if($product->exists) @method('PUT') @endif
        <div class="form-row">
            <div class="form-group"><label for="name">Product name *</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $product->name) }}" required></div>
            <div class="form-group"><label for="slug">Slug (auto if empty)</label>
                <input class="form-control" id="slug" name="slug" value="{{ old('slug', $product->slug) }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="category_id">Category</label>
                <select class="form-control" id="category_id" name="category_id">
                    <option value="">No category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select></div>
            <div class="form-group"><label for="sku">SKU</label>
                <input class="form-control" id="sku" name="sku" value="{{ old('sku', $product->sku) }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="brand">Brand</label>
                <input class="form-control" id="brand" name="brand" value="{{ old('brand', $product->brand) }}"></div>
            <div class="form-group"><label for="age_group">Age group</label>
                <input class="form-control" id="age_group" name="age_group" value="{{ old('age_group', $product->age_group) }}" placeholder="e.g. 3-6 years"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="price">Price (৳) *</label>
                <input class="form-control" type="number" step="0.01" min="0" id="price" name="price" value="{{ old('price', $product->price) }}" required></div>
            <div class="form-group"><label for="compare_price">Compare price (৳)</label>
                <input class="form-control" type="number" step="0.01" min="0" id="compare_price" name="compare_price" value="{{ old('compare_price', $product->compare_price) }}"></div>
        </div>
        <div class="form-group"><label for="stock">Stock *</label>
            <input class="form-control" type="number" min="0" id="stock" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" required></div>
        <div class="form-group"><label for="short_description">Short description</label>
            <input class="form-control" id="short_description" name="short_description" value="{{ old('short_description', $product->short_description) }}"></div>
        <div class="form-group"><label for="description">Full description</label>
            <textarea class="form-control" id="description" name="description">{{ old('description', $product->description) }}</textarea></div>
        <div class="form-group">
            <label>Product image</label>
            <img id="imagePreview" class="img-preview" src="{{ $product->exists ? $product->image_url : '' }}"
                 alt="Product image preview" style="{{ $product->exists ? '' : 'display:none' }}">
            <label for="image_file" style="font-weight:500">Upload image</label>
            <input class="form-control" type="file" id="image_file" name="image_file" accept="image/*">
            <label for="image_url" style="font-weight:500;margin-top:10px">Or image URL</label>
            <input class="form-control" type="url" id="image_url" name="image_url"
                   value="{{ old('image_url', $product->image && str_starts_with($product->image, 'http') ? $product->image : '') }}"
                   placeholder="https://...">
        </div>
        <div class="switch-row">
            <label class="checkbox-row"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> Featured / best seller</label>
            <label class="checkbox-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Active (visible in store)</label>
        </div>
        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ $product->exists ? 'Update product' : 'Create product' }}</button>
    </form>
@endsection
