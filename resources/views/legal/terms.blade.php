@extends('legal.layout')

@section('title', 'Terms of Service — Radagile')
@section('doc-title', 'Terms of Service')

@section('doc')
    <p>These terms govern your use of Radagile at radagile.com (the "Service"), operated by {{ config('legal.company') }} ("we", "us"). By creating an account or using the Service, you agree to them. If you use Radagile for an organization, you confirm you're allowed to accept these terms on its behalf.</p>

    <h2>Your account</h2>
    <ul>
        <li>Give accurate information and keep your password secure. You're responsible for activity under your account.</li>
        <li>Tell us promptly if you think your account has been used without permission.</li>
        <li>You must be at least 16 years old to use the Service. We chose 16 because it's the age at which data-protection laws such as the EU's GDPR let people agree to online services like this one without a parent's consent.</li>
    </ul>

    <h2>Using Radagile</h2>
    <p>You may use the Service to assess and improve your teams' agile practices. You agree not to:</p>
    <ul>
        <li>break the law, or upload content you don't have the right to share;</li>
        <li>invite people or send invitations in a way that amounts to spam;</li>
        <li>try to access other people's accounts, teams or data without permission;</li>
        <li>disrupt, overload, probe or reverse-engineer the Service, or get around its limits or security.</li>
    </ul>

    <h2>Your content</h2>
    <p>You keep ownership of the information you and your teams put into Radagile, such as team details and assessment answers. You give us permission to store and process it only as needed to provide and improve the Service, as described in our <a href="{{ route('legal.privacy') }}">Privacy Policy</a>. Team owners control who can join their teams and see team results. If a team owner adds a team to an organization, that organization's owner and admins can see the team's average scores, but not individual answers or comments.</p>

    <h2>Plans, billing and cancellation</h2>
    <ul>
        <li>The Free plan has the limits shown on our pricing. Paid plans are billed in advance, monthly or yearly, through Stripe.</li>
        <li>Paid plans renew automatically until cancelled. You can cancel any time from Billing; you keep access until the end of the period you've paid for.</li>
        <li>Except where required by law, payments are non-refundable.</li>
        <li>If we change prices, we'll tell you in advance, and the change applies from your next billing period.</li>
    </ul>

    <h2>AI-generated content</h2>
    <p>Some assessment questions and recommendations are generated with AI. They're meant to guide discussion, may not always be accurate or complete, and aren't professional advice. Use your own judgement when acting on them.</p>

    <h2>Our service</h2>
    <p>We work to keep Radagile available and secure, but we may change, add or remove features, and the Service may sometimes be unavailable for maintenance or reasons beyond our control. The Radagile name, logo and software belong to us.</p>

    <h2>Suspension and termination</h2>
    <p>You can stop using Radagile and ask us to delete your account at any time. We may suspend or close accounts that break these terms or put the Service or other users at risk.</p>

    <h2>Disclaimers and liability</h2>
    <p>The Service is provided "as is" and "as available", without warranties of any kind, to the fullest extent permitted by law. To the fullest extent permitted by law, we aren't liable for indirect, incidental or consequential damages, or for lost profits or data, and our total liability for any claim is limited to the amount you paid us in the 12 months before the claim.</p>

    <h2>Changes to these terms</h2>
    <p>We may update these terms. If changes are material, we'll update the effective date above and let you know by email or in the app. Continuing to use the Service after changes take effect means you accept them.</p>

    <h2>Governing law</h2>
    <p>These terms are governed by the laws of {{ config('legal.governing_law') }}, without regard to its conflict-of-law rules.</p>

    <h2>Contact</h2>
    <p>{{ config('legal.company') }}@if (filled(config('legal.mailing_address')))<br>{{ config('legal.mailing_address') }}@endif</p>
@endsection
