@extends('emails.layouts.branded')

@section('title', "Join {$organizationName} on Radagile")

@section('content')
    <h1 style="margin:0 0 16px; font-size:22px; font-weight:700; color:#141414;">
        You're invited to join {{ $organizationName }}
    </h1>

    <p style="margin:0 0 20px;">
        You've been invited to join the organization <strong>{{ $organizationName }}</strong> on Radagile
        as {{ $role === 'Admin' ? 'an' : 'a' }} <strong>{{ $role }}</strong>.
        Organizations bring teams together so you can see how they're maturing side by side.
    </p>

    @if (! $registered && $inviteOnly)
        <x-email.callout>
            <strong>Radagile is currently invite-only.</strong>
            The link below includes an access code so you can create your account.
        </x-email.callout>
    @endif

    @if ($registered)
        <x-email.button :url="$url">View invitation</x-email.button>
    @else
        <p style="margin:0 0 24px;">To accept, create a free Radagile account first. It only takes a minute.</p>
        <x-email.button :url="$url">Create account</x-email.button>
        <p style="margin:0 0 24px; font-size:13px; color:#57505F;">
            After registering, your invitation will be waiting on the Organizations page.
        </p>
    @endif

    <p style="margin:0; font-size:13px; color:#6B6378;">
        Didn't expect this invite? No action needed. You can safely ignore this email.
    </p>
@endsection
