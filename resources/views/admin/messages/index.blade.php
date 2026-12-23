@extends('layouts.admin')
@section('title', 'Messages')
@section('panel')
    <div class="panel-head"><h1>Contact messages</h1></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>From</th><th>Subject</th><th>Message</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($messages as $message)
            <tr>
                <td><b>{{ $message->name }}</b><br><small style="color:var(--muted)">{{ $message->email }}</small></td>
                <td>{{ $message->subject ?? '-' }}</td>
                <td>{{ \Illuminate\Support\Str::limit($message->message, 60) }}</td>
                <td>{{ $message->created_at->format('d M Y') }}</td>
                <td><span class="status {{ $message->is_read ? 'status-refunded' : 'status-pending' }}">{{ $message->is_read ? 'Read' : 'New' }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('admin.messages.show', $message) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="6" style="color:var(--muted)">No messages yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $messages->links('partials.pagination') }}
@endsection
