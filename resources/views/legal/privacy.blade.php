@extends('legal.layout')

@section('title', 'Privacy Policy — Radagile')
@section('doc-title', 'Privacy Policy')

@section('doc')
    <p>This policy explains what information Radagile ("we", "us") collects when you use radagile.com, how we use it, and the choices you have. Radagile is operated by {{ config('legal.company') }}.</p>

    <h2>Information we collect</h2>
    <ul>
        <li><strong>Account details:</strong> your name, email address and password (stored only as a secure hash).</li>
        <li><strong>Team information:</strong> teams you create or join, your role on each team, team settings, invitations (including the email addresses you invite) and join requests, and any organizations you create or join, with your role in each.</li>
        <li><strong>Assessment data:</strong> your answers to assessment questions and the scores and results calculated from them.</li>
        <li><strong>Launch sign-ups:</strong> if you ask to be notified at launch, the name, email and optional company you give us.</li>
        <li><strong>Billing:</strong> if you subscribe to a paid plan, payments are handled by Stripe. We receive your plan and subscription status; your card details go directly to Stripe and are never stored by us.</li>
        <li><strong>Technical data:</strong> standard server logs (such as IP address, browser type and the pages requested) used to run and secure the service.</li>
    </ul>

    <h2>How we use it</h2>
    <ul>
        <li>To provide the service: run assessments, show results, trends and recommendations, and manage teams and subscriptions.</li>
        <li>To send emails you'd expect, such as account verification, password resets, team invitations and join requests.</li>
        <li>To keep the service secure, prevent abuse and fix problems.</li>
        <li>To tell you when we launch, if you asked us to.</li>
    </ul>
    <p>We do not sell your personal information, and we do not use it for advertising.</p>

    <h2>Who can see your information</h2>
    <ul>
        <li><strong>Your teams:</strong> members of a team can see who else is on it and the team's assessment results. Team owners and leads manage membership.</li>
        <li><strong>Organizations:</strong> if a team belongs to an organization, that organization's owner and admins can see the team's name, framework and average scores (overall and per practice), its trend and what share of members took part. They can't see individual people's answers or comments. Everyone in an organization can see its members and the names of its teams. An organization's owner and admins can also create API keys that read these same team averages into their own reporting tools.</li>
        <li><strong>Public teams:</strong> if a team is made public, its name and description are listed for other signed-in users to browse and request to join.</li>
        <li><strong>Administrators</strong> of Radagile can access account and team data to operate and support the service.</li>
    </ul>

    <h2>Service providers</h2>
    <p>We use trusted providers to run Radagile. They process data only on our behalf:</p>
    <ul>
        <li><strong>DigitalOcean</strong> — hosting for our servers and database.</li>
        <li><strong>Stripe</strong> — payment processing for paid plans.</li>
        <li><strong>Mailgun</strong> — delivery of the emails we send.</li>
        <li><strong>Anthropic</strong> — the AI features: drafting assessment questions, explaining a question for your team, suggesting what to work on next from results, and checking question wording for admins. We send team-level context (such as team name, size, framework, domain, practices, question wording and average scores), never people's names, email addresses or comments.</li>
        <li><strong>Google Fonts, cdnjs and jsDelivr</strong> — fonts and page assets, which your browser loads directly from them.</li>
    </ul>

    <h2>Cookies and local storage</h2>
    <p>We use only the cookies needed to run the site: a session cookie to keep you signed in, a security token that protects forms, and an optional "remember me" cookie. We save your light/dark mode choice in your browser's local storage. We don't use advertising or analytics cookies.</p>

    <h2>How long we keep it</h2>
    <p>We keep your account and team data while your account is active. If you ask us to delete your account, we delete or anonymize your personal information within a reasonable time, except where we must keep it for legal, tax or security reasons.</p>

    <h2>Your choices and rights</h2>
    <p>You can update your name, email and password from your profile. You can ask us for a copy of your data, or ask us to correct or delete it, by emailing us. Depending on where you live, you may have additional rights under laws such as the GDPR or CCPA, and you can contact your local data protection authority.</p>

    <h2>Security</h2>
    <p>We protect your data with encrypted connections (HTTPS), hashed passwords and access controls. No service is perfectly secure, so please use a strong, unique password.</p>

    <h2>Children</h2>
    <p>Radagile is for workplace teams and isn't directed to children under 16, the age at which laws such as the EU's GDPR let people consent to online services without a parent's permission. We don't knowingly collect information from anyone younger; if you believe a child has given us their information, contact us and we'll delete it.</p>

    <h2>Changes to this policy</h2>
    <p>If we make material changes, we'll update the effective date above and, where appropriate, let you know by email or in the app.</p>

    <h2>Contact</h2>
    <p>{{ config('legal.company') }}@if (filled(config('legal.mailing_address')))<br>{{ config('legal.mailing_address') }}@endif</p>
@endsection
