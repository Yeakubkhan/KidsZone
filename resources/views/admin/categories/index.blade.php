@extends('layouts.admin')
@section('title', 'Categories')
@section('panel')
    <div class="panel-head"><h1>Categories</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-sm"><i class="fa-solid fa-plus"></i> Add category</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Category</th><th>Products</th><th>Sort</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($categories as $category)
            <tr>
                <td><div style="display:flex;gap:12px;align-items:center">
                    <img class="thumb" src="{{ $category->image_url }}" alt="{{ $category->name }}">
                    <div><b>{{ $category->name }}</b><br><small style="color:var(--muted)">/{{ $category->slug }}</small></div>
                </div></td>
                <td>{{ $category->products_count }}</td>
                <td>{{ $category->sort_order }}</td>
                <td><span class="status {{ $category->is_active ? 'status-delivered' : 'status-cancelled' }}">{{ $category->is_active ? 'Active' : 'Hidden' }}</span></td>
                <td><div class="action-btns">
                    <a href="{{ route('admin.categories.edit', $category) }}" title="Edit"><i class="fa-solid fa-pen"></i></a>
                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" data-confirm="Delete this category?">
                        @csrf @method('DELETE')
                        <button type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:var(--muted)">No categories yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $categories->links('partials.pagination') }}
@endsection
