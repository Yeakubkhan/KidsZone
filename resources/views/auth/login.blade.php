@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="container"><div class="auth-wrap"><div class="card auth-card">
    <h1>Welcome back</h1>
    <p class="sub">Login to track orders, manage your wishlist and checkout faster.</p>
    <form action="{{ route('login.store') }}" method="POST">
        @csrf
        <div class="form-group"><label for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus></div>
        <div class="form-group"><label for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" required></div>
        <div class="form-group checkbox-row">
            <input type="checkbox" id="remember" name="remember" value="1">
            <label for="remember" style="margin:0">Remember me</label>
        </div>
        <button class="btn btn-block" type="submit">Login</button>
    </form>
    <p style="text-align:center;margin:18px 0 0">New to KidsZone? <a href="{{ route('register') }}" style="color:var(--orange);font-weight:700">Create an account</a></p>
    {{-- <div class="demo-box">
        <b>Demo accounts</b><br>
        Admin: admin@kidszone.test / password<br>
        Customer: customer@kidszone.test / password
    </div> --}}
</div></div></div>
@endsection
