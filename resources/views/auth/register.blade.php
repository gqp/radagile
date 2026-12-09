@extends('layouts.home')

@section('title', 'Create your account — Radagile')

@section('content')
    <x-auth-card title="Create your free account" subtitle="Assess your first team in minutes. No card needed.">
        <form method="POST" action="{{ route('register') }}" class="auth-form">
            @csrf

            <div class="mb-3">
                <label for="name" class="form-label">{{ __('Name') }}</label>
                <input id="name" type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autocomplete="name" autofocus>
                @error('name')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            {{-- Invite code: only when invite-only mode is on --}}
            @if ($inviteOnly)
                <div class="mb-3">
                    <label for="invite_code" class="form-label">{{ __('Invite Code') }}</label>
                    <input id="invite_code" type="text" class="form-control @error('invite_code') is-invalid @enderror" name="invite_code" value="{{ old('invite_code') }}">
                    @error('invite_code')
                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            @endif

            <div class="mb-3">
                <label for="email" class="form-label">{{ __('Email Address') }}</label>
                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email">
                @error('email')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">{{ __('Password') }}</label>
                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password" aria-describedby="password-help">
                <div id="password-help" class="form-text">At least 8 characters, with uppercase, lowercase, a number, and a symbol.</div>
                @error('password')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="mb-4">
                <label for="password-confirm" class="form-label">{{ __('Confirm Password') }}</label>
                <input id="password-confirm" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password">
            </div>

            <p class="form-text mb-3">By creating an account you agree to our <a href="{{ route('legal.terms') }}">Terms of Service</a> and <a href="{{ route('legal.privacy') }}">Privacy Policy</a>.</p>

            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Create account') }}</button>
        </form>

        <x-slot:footer>
            Already have an account? <a href="{{ route('login') }}">Log in</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
