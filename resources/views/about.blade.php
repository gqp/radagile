@extends('layouts.home')

@section('title', 'About — Radagile')

@section('content')
    {{-- Shown while the landing page isn't live; afterwards /about redirects to /#about. --}}
    <div class="site-page">
        @include('site.about-section')

        <section class="l-band" aria-labelledby="why-heading">
            <div class="l-wrap">
                <h2 id="why-heading" class="l-band__eyebrow">Why this matters</h2>
                <p class="l-band__quote">Teams follow the motions — stand-ups, retros, velocity — without truly evolving. Leaders can't measure progress, and nobody knows if agile is actually working.</p>
                <p class="l-band__text">The result? Stagnation, frustration, and missed opportunities for real growth. Radagile turns that into data: where each team stands, what's holding it back, and what to try next.</p>
            </div>
        </section>
    </div>
@endsection
