@extends('layouts.admin')
@section('title', 'Message')
@section('panel')
    <div class="panel-head"><h1>{{ $message->subject ?? 'Contact message' }}</h1>
        <a href="{{ route('admin.messages.index') }}" class="btn btn-outline btn-sm">Back to messages</a></div>
    <div class="card">
        <dl class="kv">
            <dt>From</dt><dd>{{ $message->name }} ({{ $message->email }})</dd>
            <dt>Phone</dt><dd>{{ $message->phone ?? '-' }}</dd>
            <dt>Received</dt><dd>{{ $message->created_at->format('d M Y, h:i A') }}</dd>
        </dl>
        <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
        <p style="white-space:pre-line;margin:0">{{ $message->message }}</p>
        <div style="display:flex;gap:12px;margin-top:24px">
            <a href="mailto:{{ $message->email }}" class="btn btn-sm"><i class="fa-solid fa-reply"></i> Reply by email</a>
            <form action="{{ route('admin.messages.destroy', $message) }}" method="POST" data-confirm="Delete this message?">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline btn-sm" style="color:#e11d48;border-color:#fda4af">
                    <i class="fa-solid fa-trash"></i> Delete</button>
            </form>
        </div>
    </div>
@endsection
