@extends('layouts.home')

@section('content')
    <div class="site-page">
        <article class="l-wrap legal-doc">
            <p class="l-eyebrow">Legal</p>
            <h1>@yield('doc-title')</h1>
            <p class="legal-doc__meta">Effective {{ config('legal.effective_date') }} · {{ config('legal.company') }}</p>
            @yield('doc')
            <p class="legal-doc__contact">Questions? Email <a href="mailto:{{ config('legal.contact_email') }}">{{ config('legal.contact_email') }}</a>.</p>
        </article>
    </div>
@endsection
