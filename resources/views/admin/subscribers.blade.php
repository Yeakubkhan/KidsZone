@extends('layouts.admin')
@section('title', 'Newsletter subscribers')
@section('panel')
    <div class="panel-head"><h1>Newsletter subscribers</h1></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Email</th><th>Subscribed</th><th></th></tr></thead>
        <tbody>
        @forelse($subscribers as $subscriber)
            <tr>
                <td>{{ $subscriber->email }}</td>
                <td>{{ $subscriber->created_at->format('d M Y') }}</td>
                <td><div class="action-btns">
                    <form action="{{ route('admin.subscribers.destroy', $subscriber) }}" method="POST" data-confirm="Remove this subscriber?">
                        @csrf @method('DELETE')
                        <button type="submit" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="3" style="color:var(--muted)">No subscribers yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $subscribers->links('partials.pagination') }}
@endsection
