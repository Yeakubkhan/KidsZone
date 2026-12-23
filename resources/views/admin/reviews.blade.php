@extends('layouts.admin')
@section('title', 'Reviews')
@section('panel')
    <div class="panel-head"><h1>Reviews</h1></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Date</th><th></th></tr></thead>
        <tbody>
        @forelse($reviews as $review)
            <tr>
                <td>{{ $review->product->name ?? '-' }}</td>
                <td>{{ $review->user->name ?? '-' }}</td>
                <td><span class="stars">@for($i = 1; $i <= 5; $i++)<i class="fa-solid fa-star {{ $i <= $review->rating ? '' : 'muted' }}"></i>@endfor</span></td>
                <td>{{ $review->comment }}</td>
                <td>{{ $review->created_at->format('d M Y') }}</td>
                <td><div class="action-btns">
                    <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" data-confirm="Delete this review?">
                        @csrf @method('DELETE')
                        <button type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6" style="color:var(--muted)">No reviews yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $reviews->links('partials.pagination') }}
@endsection
