@props(['title', 'subtitle' => null])
{{-- Centred brand card used by login, register, password and verify pages. --}}
<section class="auth-wrap">
    <div class="auth-card">
        <img class="auth-card__mark" src="{{ asset('imgs/brand/radagile-mark-color.svg') }}" alt="">
        <h1 class="auth-card__title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="auth-card__subtitle">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
        @isset($footer)
            <div class="auth-card__footer">{{ $footer }}</div>
        @endisset
    </div>
</section>
