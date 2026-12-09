@extends('layouts.home')

@section('title', 'Verify your email — Radagile')

@section('content')
    <x-auth-card title="Check your email" subtitle="Before you continue, please click the verification link we sent to your email address.">
        @if (session('resent'))
            <div class="alert alert-success" role="alert">
                {{ __('A fresh verification link has been sent to your email address.') }}
            </div>
        @endif

        <div class="text-body-secondary">
            {{ __('If you did not receive the email') }},
            <form class="d-inline" method="POST" action="{{ route('verification.resend') }}">
                @csrf
                <button type="submit" class="btn btn-link p-0 m-0 align-baseline">{{ __('click here to request another') }}</button>.
            </form>
        </div>
    </x-auth-card>
@endsection
