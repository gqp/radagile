@extends('layouts.home')

@section('title', 'Confirm your password — Radagile')

@section('content')
    <x-auth-card title="Confirm your password" subtitle="Please confirm your password before continuing.">
        <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
            @csrf

            <div class="mb-4">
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

            <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Confirm Password') }}</button>
        </form>
    </x-auth-card>
@endsection
