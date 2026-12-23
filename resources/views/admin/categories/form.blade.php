@extends('layouts.admin')
@section('title', $category->exists ? 'Edit category' : 'Add category')
@section('panel')
    <div class="panel-head"><h1>{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline btn-sm">Back to categories</a></div>
    <form class="card" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
          method="POST" enctype="multipart/form-data">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <div class="form-row">
            <div class="form-group"><label for="name">Category name *</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $category->name) }}" required></div>
            <div class="form-group"><label for="slug">Slug (auto if empty)</label>
                <input class="form-control" id="slug" name="slug" value="{{ old('slug', $category->slug) }}"></div>
        </div>
        <div class="form-group"><label for="description">Description</label>
            <textarea class="form-control" id="description" name="description">{{ old('description', $category->description) }}</textarea></div>
        <div class="form-group">
            <label>Category image</label>
            <img id="imagePreview" class="img-preview" src="{{ $category->exists ? $category->image_url : '' }}"
                 alt="Category image preview" style="{{ $category->exists ? '' : 'display:none' }}">
            <label for="image_file" style="font-weight:500">Upload image</label>
            <input class="form-control" type="file" id="image_file" name="image_file" accept="image/*">
            <label for="image_url" style="font-weight:500;margin-top:10px">Or image URL</label>
            <input class="form-control" type="url" id="image_url" name="image_url"
                   value="{{ old('image_url', $category->image && str_starts_with($category->image, 'http') ? $category->image : '') }}"
                   placeholder="https://...">
        </div>
        <div class="form-row">
            <div class="form-group"><label for="sort_order">Sort order</label>
                <input class="form-control" type="number" min="0" id="sort_order" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"></div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:12px">
                <label class="checkbox-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Active</label>
            </div>
        </div>
        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ $category->exists ? 'Update category' : 'Create category' }}</button>
    </form>
@endsection
