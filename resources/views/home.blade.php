@extends('layouts.home')

@section('title', 'Radagile — Coming Soon')

@section('content')
    {{-- Coming Soon: "/" until Admin → Settings → Live homepage is switched on. --}}
    <section class="coming-soon">
        <video class="coming-soon__video" autoplay muted loop playsinline aria-hidden="true">
            <source src="{{ asset('vids/home.mp4') }}" type="video/mp4">
        </video>
        <div class="coming-soon__veil" aria-hidden="true"></div>

        <div class="coming-soon__inner">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="coming-soon__hexes" aria-hidden="true">
                <span class="l-hex l-hex--1"></span><span class="l-hex l-hex--2"></span><span class="l-hex l-hex--3"></span><span class="l-hex l-hex--4"></span>
            </div>
            <p class="coming-soon__eyebrow">Coming Soon</p>
            <h1 class="coming-soon__title">A new era of team growth is almost here.</h1>
            <p class="coming-soon__lead">Agile maturity assessments that show every team where it stands and what to work on next.</p>

            @if (\App\Models\Setting::get('notify_me'))
                <button type="button" class="btn btn-lg coming-soon__cta" data-bs-toggle="modal" data-bs-target="#notifyMeModal">Notify me at launch</button>
            @endif
        </div>
    </section>

    @if (\App\Models\Setting::get('notify_me'))
        <div class="modal fade" id="notifyMeModal" tabindex="-1" aria-labelledby="notifyMeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="notifyMeModalLabel">Stay informed</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="{{ route('notify.store') }}">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" id="name" required autocomplete="name">
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" id="email" required autocomplete="email">
                            </div>
                            <div class="mb-3">
                                <label for="company" class="form-label">Company (Optional)</label>
                                <input type="text" name="company" class="form-control" id="company" autocomplete="organization">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Notify me</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
