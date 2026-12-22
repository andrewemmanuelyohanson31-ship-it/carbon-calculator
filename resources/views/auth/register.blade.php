@extends('layouts.app')

@section('title', 'Create account')

@section('content')
    <h1>Create an account</h1>
    <p class="lead"></p>

    <form method="POST" action="{{ route('register') }}" class="card auth-card">
        @csrf
        <x-text-field name="name" label="Name" autocomplete="name" />
        <x-text-field name="email" label="Email" type="email" autocomplete="email" />
        <x-text-field name="password" label="Password (min. 8 characters)" type="password" autocomplete="new-password" />
        <x-text-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" />
        <div class="actions"><button class="btn" type="submit">Create account</button></div>
    </form>
    <p class="muted">Already registered? <a href="{{ route('login') }}">Log in</a>.</p>
@endsection
