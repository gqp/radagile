@extends('layouts.home')

@section('title', 'Set a new password — Radagile')

@section('content')
    <x-auth-card title="Set a new password" subtitle="You need to choose a new password before you continue.">
        @if (session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.force.reset.process') }}" class="auth-form">
            @csrf

            <div class="mb-3">
                <label for="password" class="form-label">New Password</label>
                <input type="password" id="password" name="password" class="form-control" required autocomplete="new-password" aria-describedby="password-help">
                <div id="password-help" class="form-text">At least 8 characters, with uppercase, lowercase, a number, and a symbol.</div>
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="form-label">Confirm New Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100">Set New Password</button>
        </form>
    </x-auth-card>
@endsection
