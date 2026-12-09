<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Radagile — Agile maturity assessments for growing teams</title>
    <meta name="description" content="Radagile measures how your teams really work — stand-ups, planning, retros, code quality and more — then shows exactly where to grow next.">
    <meta property="og:title" content="Radagile — A New Era of Team Growth">
    <meta property="og:description" content="Agile maturity assessments that show every team where it stands and what to work on next.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:type" content="website">
    @include('layouts.partials.favicons')

    {{-- Set the theme before first paint: saved choice, else the OS setting. --}}
    <script>
        (function () {
            var t = null;
            try { t = localStorage.getItem('radagile-theme'); } catch (e) {}
            if (t !== 'light' && t !== 'dark') {
                t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.dataset.theme = t;
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="landing">
<a class="l-skip" href="#main">Skip to content</a>

{{-- ============ NAV (purple bar) ============ --}}
<header class="l-nav" data-nav>
    <div class="l-wrap l-nav__bar">
        <a href="{{ url('/') }}" class="l-nav__logo" aria-label="radagile.com home">
            <img src="{{ asset('imgs/brand/radagile-horizontal-color-reversed.svg') }}" alt="radagile.com" width="190" height="34">
        </a>
        <nav class="l-nav__links" aria-label="Main">
            <a href="#how">How it works</a>
            <a href="#features">Features</a>
            @if ($plans->isNotEmpty())<a href="#pricing">Pricing</a>@endif
            <a href="{{ route('about') }}">About</a>
        </nav>
        <div class="l-nav__actions">
            <button type="button" class="l-icon-btn" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false">
                <svg class="l-theme-icon--moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                <svg class="l-theme-icon--sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
            @auth
                <a href="{{ route('dashboard') }}" class="l-btn l-btn--lavender l-nav__cta">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="l-nav__login">Log in</a>
                <a href="{{ route('register') }}" class="l-btn l-btn--lavender l-nav__cta">Start free</a>
            @endauth
            <button type="button" class="l-icon-btn l-nav__menu-btn" data-menu-toggle aria-label="Open menu" aria-expanded="false" aria-controls="mobile-menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <nav class="l-wrap l-nav__mobile" id="mobile-menu" aria-label="Mobile">
        <a href="#how">How it works</a>
        <a href="#features">Features</a>
        @if ($plans->isNotEmpty())<a href="#pricing">Pricing</a>@endif
        <a href="{{ route('about') }}">About</a>
        @auth
            <a href="{{ route('dashboard') }}">Dashboard</a>
        @else
            <a href="{{ route('login') }}">Log in</a>
            <a href="{{ route('register') }}">Start free</a>
        @endauth
    </nav>
</header>

<main id="main">

{{-- ============ HERO CAROUSEL ============ --}}
<section class="l-hero" data-carousel data-interval="7" aria-roledescription="carousel" aria-label="Radagile highlights">
    <div class="l-carousel__viewport" data-viewport>
        <div class="l-carousel__track" data-track>

            {{-- Slide 1: radar --}}
            <div class="l-slide" data-slide role="group" aria-roledescription="slide" aria-label="1 of 4">
                <div class="l-slide__inner">
                    <div class="l-slide__text">
                        <span class="l-chip">A new era of team growth</span>
                        <h1 class="l-display">Stop doing agile. Start <span class="l-accent">being</span> agile.</h1>
                        <p class="l-lead">Radagile measures how your teams really work — stand-ups, planning, retros, code quality and more — then shows exactly where to grow next, assessment after assessment.</p>
                        <div class="l-slide__ctas">
                            <a href="{{ route('register') }}" class="l-btn l-btn--primary">Start free — no card needed</a>
                            <a href="#how" class="l-btn l-btn--ghost">See how it works</a>
                        </div>
                    </div>
                    <figure class="l-radar">
                        <figcaption>
                            <strong>Example team · maturity radar</strong>
                            <span class="l-legend">
                                <span><span class="l-swatch" style="background: var(--prev-fill); border: 1px solid #A97FD3"></span>Last quarter</span>
                                <span><span class="l-swatch" style="background: var(--accent)"></span>Now</span>
                            </span>
                        </figcaption>
                        <svg viewBox="-60 -6 460 352" role="img" aria-label="Example radar chart of eight practice areas, with this quarter's scores higher than last quarter's in every area">
                            <polygon class="grid" points="170,140 191.2,148.8 200,170 191.2,191.2 170,200 148.8,191.2 140,170 148.8,148.8"/>
                            <polygon class="grid" points="170,110 212.4,127.6 230,170 212.4,212.4 170,230 127.6,212.4 110,170 127.6,127.6"/>
                            <polygon class="grid" points="170,80 233.6,106.4 260,170 233.6,233.6 170,260 106.4,233.6 80,170 106.4,106.4"/>
                            <polygon class="grid" points="170,50 254.9,85.1 290,170 254.9,254.9 170,290 85.1,254.9 50,170 85.1,85.1"/>
                            <path class="grid" d="M170 170L170 50M170 170L254.9 85.1M170 170L290 170M170 170L254.9 254.9M170 170L170 290M170 170L85.1 254.9M170 170L50 170M170 170L85.1 85.1"/>
                            <polygon class="prev" points="170,107 203.9,136.1 242,170 208.2,208.2 170,248 140.3,199.7 113,170 123.3,123.3"/>
                            <polygon class="now" points="170,74 229.4,110.6 272,170 225.2,225.2 170,275 121.2,218.8 83,170 104.2,104.2"/>
                            <text x="170" y="30" text-anchor="middle">Stand-ups</text>
                            <text x="266" y="70">Planning</text>
                            <text x="302" y="174">Retros</text>
                            <text x="266" y="280">Backlog</text>
                            <text x="170" y="320" text-anchor="middle">Collaboration</text>
                            <text x="74" y="280" text-anchor="end">Code quality</text>
                            <text x="38" y="174" text-anchor="end">Dependencies</text>
                            <text x="74" y="70" text-anchor="end">Incidents</text>
                        </svg>
                    </figure>
                </div>
            </div>

            {{-- Slide 2: honeycomb --}}
            <div class="l-slide l-slide--center" data-slide role="group" aria-roledescription="slide" aria-label="2 of 4">
                <div class="l-slide__inner">
                    <div class="l-hexes" aria-hidden="true">
                        <div class="l-hex l-hex--1"></div>
                        <div class="l-hex l-hex--2"></div>
                        <div class="l-hex l-hex--3"></div>
                        <div class="l-hex l-hex--4"></div>
                    </div>
                    <h2 class="l-big">Small steps. <span class="l-accent">Compounding</span> growth.</h2>
                    <p class="l-lead">Agile maturity assessments show every team where it stands today and what to work on next — so each sprint builds on the last.</p>
                    <div class="l-slide__ctas">
                        <a href="{{ route('register') }}" class="l-btn l-btn--primary">Assess your team free</a>
                        <a href="#features" class="l-btn l-btn--ghost">What we measure</a>
                    </div>
                </div>
            </div>

            {{-- Slide 3: staircase --}}
            <div class="l-slide l-slide--stairs" data-slide role="group" aria-roledescription="slide" aria-label="3 of 4">
                <div class="l-slide__inner">
                    <div class="l-slide__text">
                        <p class="l-eyebrow">Agile maturity assessment</p>
                        <h2 class="l-huge">Every team is on a step. <span class="l-accent">Find yours.</span></h2>
                        <p class="l-lead">Score how your team really works, see the next step up, and track the climb.</p>
                        <div class="l-slide__ctas">
                            <a href="{{ route('register') }}" class="l-btn l-btn--primary">Take the first step
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        </div>
                    </div>
                    <div class="l-stairs" aria-hidden="true">
                        <div style="height: 20%; background: var(--step0); color: var(--step-text)">0</div>
                        <div style="height: 40%; background: var(--step1); color: var(--step-text)">1</div>
                        <div style="height: 60%; background: #A97FD3; color: #FFFFFF">2</div>
                        <div style="height: 80%; background: #7F4BAE; color: #FFFFFF">3</div>
                        <div style="height: 100%; background: var(--step4); color: var(--step4-text)">4</div>
                    </div>
                </div>
            </div>

            {{-- Slide 4: console (always dark) --}}
            <div class="l-slide l-slide--console" data-slide data-dark-slide role="group" aria-roledescription="slide" aria-label="4 of 4">
                <div class="l-slide__inner">
                    <div class="l-slide__text">
                        <p class="l-mono l-console-cmd">$ radagile assess --team yours</p>
                        <h2 class="l-display">Agile maturity, measured like you mean it.</h2>
                        <p class="l-lead">Score every team across eight practices, track the trend after each assessment, and get AI-powered next steps for the weakest area.</p>
                        <div class="l-slide__ctas">
                            <a href="{{ route('register') }}" class="l-btn l-btn--lavender">Assess a team free</a>
                        </div>
                    </div>
                    @php
                        $bars = [['Stand-ups', 3.6], ['Retros', 3.4], ['Planning', 3.2], ['Code quality', 2.9], ['Dependencies', 2.3]];
                    @endphp
                    <div class="l-dash" role="img" aria-label="Example team dashboard: maturity 3.1 out of 4, up 0.4, weakest area Dependencies">
                        <div class="l-dash__label l-mono">example-team / assessment #6</div>
                        <div class="l-dash__stats">
                            <div class="l-dash__stat"><div class="l-dash__label">Maturity</div><div class="l-dash__value">3.1<small> / 4</small></div></div>
                            <div class="l-dash__stat"><div class="l-dash__label">Trend</div><div class="l-dash__value" style="color: #8FD9B6">▲ 0.4</div></div>
                            <div class="l-dash__stat"><div class="l-dash__label">Weakest</div><div style="font-size: 18px; font-weight: 600; line-height: 1.2; margin-top: 6px">Dependencies</div></div>
                        </div>
                        <div class="l-dash__bars">
                            @foreach ($bars as [$name, $value])
                                <div class="l-bar">
                                    <span class="l-bar__name">{{ $name }}</span>
                                    <span class="l-bar__track"><span class="l-bar__fill {{ $value < 2.6 ? 'l-bar__fill--low' : '' }}" style="width: {{ $value / 4 * 100 }}%"></span></span>
                                    <span class="l-bar__num l-mono">{{ number_format($value, 1) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <div class="l-carousel__controls">
        <div class="l-wrap">
            <button type="button" class="l-icon-btn" data-prev aria-label="Previous slide">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            </button>
            <div class="l-dots">
                @foreach (range(1, 4) as $n)
                    <button type="button" class="l-dot" data-dot aria-label="Go to slide {{ $n }}" aria-current="{{ $n === 1 ? 'true' : 'false' }}"><span></span></button>
                @endforeach
            </div>
            <button type="button" class="l-icon-btn" data-next aria-label="Next slide">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </button>
            <button type="button" class="l-icon-btn" data-play aria-label="Pause slideshow" style="margin-left: 6px">
                <svg class="l-play-icon--pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                <svg class="l-play-icon--play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5l12 7-12 7z"/></svg>
            </button>
        </div>
    </div>
</section>

{{-- ============ HOW IT WORKS ============ --}}
<section id="how" class="l-wrap l-section">
    <h2 class="l-h2">How it works</h2>
    <p class="l-intro">Three steps, then repeat every sprint, month or quarter — whatever rhythm fits your team.</p>
    <div class="l-grid">
        <div class="l-card">
            <span class="l-step">1</span>
            <h3>Set up your team</h3>
            <p>Pick Scrum or Kanban, invite people as leads, members or observers, and keep the team private or make it public.</p>
        </div>
        <div class="l-card">
            <span class="l-step">2</span>
            <h3>Take an assessment</h3>
            <p>Everyone answers honest, practical questions across eight areas of how you work — from stand-ups to incident response.</p>
        </div>
        <div class="l-card">
            <span class="l-step">3</span>
            <h3>Grow, and see it</h3>
            <p>Your maturity score, trend and weakest area show where to focus. Run it again and watch the shape grow.</p>
        </div>
    </div>
</section>

{{-- ============ FEATURES ============ --}}
<section id="features" class="l-wrap l-section">
    <h2 class="l-h2">Everything a growing team needs</h2>
    <div class="l-features">
        <div class="l-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
            <div><h3>Maturity over time</h3><p>Every assessment adds a point to your trend, so progress is something you can show, not just feel.</p></div>
        </div>
        <div class="l-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <div><h3>Blind spots, found early</h3><p>See your weakest category and the anti-patterns behind it before they turn into blockers.</p></div>
        </div>
        <div class="l-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/></svg>
            <div><h3>AI-powered questions</h3><p>Assessments tailored to your team's framework and domain — not a generic checklist.</p></div>
        </div>
        <div class="l-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 6 4.8"/></svg>
            <div><h3>Roles that fit real teams</h3><p>Leads, members and observers each see what they need. Invite by email in seconds.</p></div>
        </div>
        <div class="l-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/></svg>
            <div><h3>Scrum or Kanban</h3><p>Questions follow the way your team actually runs, across product, design, development, DevOps and marketing.</p></div>
        </div>
        <div class="l-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
            <div><h3>Private or public teams</h3><p>Keep a team invite-only, or list it publicly and let people ask to join.</p></div>
        </div>
    </div>
</section>

{{-- ============ WHY ============ --}}
<section class="l-band" aria-labelledby="why-heading">
    <div class="l-wrap">
        <h2 id="why-heading" class="l-band__eyebrow">Why this matters</h2>
        <p class="l-band__quote">Teams follow the motions — stand-ups, retros, velocity — without truly evolving. Leaders can't measure progress, and nobody knows if agile is actually working.</p>
        <p class="l-band__text">Radagile turns that feeling into data: a clear picture of where each team stands, what's holding it back, and what to try next.</p>
    </div>
</section>

{{-- ============ PRICING (active plans from Admin → Plans) ============ --}}
@if ($plans->isNotEmpty())
<section id="pricing" class="l-wrap l-pricing">
    <h2 class="l-h2">Simple pricing</h2>
    <p class="l-intro">Start free. Upgrade when your teams outgrow it.</p>
    <div class="l-plans">
        @foreach ($plans as $plan)
            @php
                $isFree = (float) $plan->price == 0.0;
                $per = ['monthly' => '/ month', 'yearly' => '/ year'][$plan->interval] ?? '';
            @endphp
            <div class="l-plan {{ $plan->interval === 'monthly' ? 'l-plan--featured' : '' }}">
                <h3>{{ trim(preg_replace('/\s*Plan$/i', '', $plan->name)) }}</h3>
                <p class="l-plan__price">${{ $isFree ? '0' : number_format((float) $plan->price, 2) }}@if ($per)<small> {{ $per }}</small>@endif</p>
                <ul>
                    @if ($plan->max_teams)<li>{{ $plan->max_teams }} {{ Str::plural('team', $plan->max_teams) }}</li>@endif
                    @if ($plan->max_members)<li>Up to {{ $plan->max_members }} members per team</li>@endif
                    @foreach ((array) $plan->features as $feature)<li>{{ $feature }}</li>@endforeach
                </ul>
                <a href="{{ route('register') }}" class="l-btn {{ $plan->interval === 'monthly' ? 'l-btn--primary' : 'l-btn--ghost' }}">{{ $isFree ? 'Start free' : 'Choose '.strtolower(trim(preg_replace('/\s*Plan$/i', '', $plan->name))) }}</a>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ============ CTA ============ --}}
<section class="l-wrap l-cta">
    <div class="l-cta__box">
        <img src="{{ asset('imgs/brand/radagile-mark-color.svg') }}" alt="">
        <h2>Find out where your team really stands.</h2>
        <p class="l-muted">Free for one team. No card needed.</p>
        <a href="{{ route('register') }}" class="l-btn l-btn--primary">Create your free account</a>
    </div>
</section>

</main>

<footer class="l-footer">
    <div class="l-wrap">
        <span>&copy; {{ date('Y') }} Radagile.com — A New Era of Team Growth</span>
        <nav aria-label="Footer">
            <a href="{{ route('about') }}">About</a>
            @if ($plans->isNotEmpty())<a href="#pricing">Pricing</a>@endif
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Log in</a>
            @endauth
        </nav>
    </div>
</footer>
</body>
</html>
