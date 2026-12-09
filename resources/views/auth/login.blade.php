@extends('layouts.home')

@section('title', 'Log in — Radagile')

@section('content')
    <x-auth-card title="Welcome back" subtitle="Log in to see how your teams are growing.">
        <form method="POST" action="{{ route('login') }}" class="auth-form">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label">{{ __('Email Address') }}</label>
                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
                @error('email')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-baseline">
                    <label for="password" class="form-label">{{ __('Password') }}</label>
                    @if (Route::has('password.request'))
                        <a class="small" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                    @endif
                </div>
                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
                @error('password')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="form-check-label" for="remember">{{ __('Remember me') }}</label>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Log in') }}</button>
        </form>

        <x-slot:footer>
            New to Radagile? <a href="{{ route('register') }}">Create a free account</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
