@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <h1>Log in</h1>
    <p class="lead"></p>

    <form method="POST" action="{{ route('login') }}" class="card auth-card">
        @csrf
        <x-text-field name="email" label="Email" type="email" autocomplete="email" />
        <x-text-field name="password" label="Password" type="password" autocomplete="current-password" />
        <div class="field checks"><label><input type="checkbox" name="remember" value="1"> Remember me</label></div>
        <div class="actions"><button class="btn" type="submit">Log in</button></div>
    </form>
    <p class="muted">No account? <a href="{{ route('register') }}">Create one</a> or <a href="{{ route('calculator.choose') }}">keep using the calculator without logging in</a>.</p>
@endsection
