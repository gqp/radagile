@extends('emails.layouts.branded')

@section('title', $isTestUser ? 'Your Test Account Is Ready' : 'Welcome to Radagile')

@section('content')
    <h1 style="margin:0 0 16px; font-size:22px; font-weight:700; color:#141414;">
        Hi {{ $name }}, welcome to Radagile 🌱
    </h1>

    <p style="margin:0 0 24px;">
        {{ $isTestUser ? 'Your test user account has been created.' : 'Your account has been created.' }}
        Here are your login credentials:
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%; margin:0 0 24px; background-color:#F7F3FB; border:1px solid #EFE6F8; border-radius:8px;">
        <tr>
            <td style="padding:16px 20px;">
                <p style="margin:0 0 8px; font-size:14px; color:#57505F;">Email</p>
                <p style="margin:0 0 16px; font-size:16px; font-weight:700; color:#141414;">{{ $email }}</p>
                <p style="margin:0 0 8px; font-size:14px; color:#57505F;">Temporary Password</p>
                <p style="margin:0; font-size:16px; font-weight:700; color:#141414;">{{ $password }}</p>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 24px;">
        Please log in and change your password. Your email will be automatically verified after the password reset.
    </p>

    <x-email.button :url="url('/login')">Log In</x-email.button>

    <p style="margin:0; font-size:13px; color:#6B6378;">
        Thank you for using Radagile!
    </p>
@endsection
