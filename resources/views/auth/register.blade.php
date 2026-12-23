@extends('layouts.app')
@section('title', 'Register')
@section('content')
<div class="container"><div class="auth-wrap"><div class="card auth-card">
    <h1>Create your account</h1>
    <p class="sub">Join KidsZone for faster checkout, order tracking and wishlist.</p>
    <form action="{{ route('register.store') }}" method="POST">
        @csrf
        <div class="form-group"><label for="name">Full name</label>
            <input class="form-control" id="name" name="name" value="{{ old('name') }}" required autofocus></div>
        <div class="form-group"><label for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required></div>
        <div class="form-group"><label for="phone">Phone</label>
            <input class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX"></div>
        <div class="form-group"><label for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" required></div>
        <div class="form-group"><label for="password_confirmation">Confirm password</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required></div>
        <button class="btn btn-block" type="submit">Create account</button>
    </form>
    <p style="text-align:center;margin:18px 0 0">Already have an account? <a href="{{ route('login') }}" style="color:var(--orange);font-weight:700">Login</a></p>
</div></div></div>
@endsection
