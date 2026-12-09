@extends('layouts.home')

@section('title', 'Forgot your password — Radagile')

@section('content')
    <x-auth-card title="Forgot your password?" subtitle="Enter your email and we'll send you a link to reset it.">
        @if (session('status'))
            <div class="alert alert-success" role="alert">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
            @csrf

            <div class="mb-4">
                <label for="email" class="form-label">{{ __('Email Address') }}</label>
                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
                @error('email')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Send Password Reset Link') }}</button>
        </form>

        <x-slot:footer>
            Remembered it? <a href="{{ route('login') }}">Back to log in</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
