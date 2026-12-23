@extends('layouts.account')
@section('title', 'Profile')
@section('panel')
    <div class="panel-head"><h1>My profile</h1></div>
    <div class="panel-grid">
        <form class="card" action="{{ route('account.profile.update') }}" method="POST">
            @csrf
            <h3 style="margin-top:0">Personal information</h3>
            <div class="form-group"><label for="name">Full name</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="form-group"><label for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required></div>
            <div class="form-group"><label for="phone">Phone</label>
                <input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"></div>
            <div class="form-group"><label for="address">Address</label>
                <textarea class="form-control" id="address" name="address">{{ old('address', $user->address) }}</textarea></div>
            <button class="btn" type="submit">Save changes</button>
        </form>
        <form class="card" action="{{ route('account.password.update') }}" method="POST">
            @csrf
            <h3 style="margin-top:0">Change password</h3>
            <div class="form-group"><label for="current_password">Current password</label>
                <input class="form-control" type="password" id="current_password" name="current_password" required></div>
            <div class="form-group"><label for="password">New password</label>
                <input class="form-control" type="password" id="password" name="password" required></div>
            <div class="form-group"><label for="password_confirmation">Confirm new password</label>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required></div>
            <button class="btn btn-navy" type="submit">Change password</button>
        </form>
    </div>
@endsection
