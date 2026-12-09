{{-- AI "What should we work on next?" content (ResultsFeedback). --}}
<p class="mb-3">{{ $feedback['summary'] ?? '' }}</p>

@if (! empty($feedback['strengths']))
    <h3 class="h6 fw-semibold mb-2"><i class="bi bi-hand-thumbs-up text-success" aria-hidden="true"></i> Strengths</h3>
    <ul class="mb-3">
        @foreach ($feedback['strengths'] as $s)
            <li><strong>{{ $s['area'] }}:</strong> {{ $s['why'] }}</li>
        @endforeach
    </ul>
@endif

@if (! empty($feedback['focus_areas']))
    <h3 class="h6 fw-semibold mb-2"><i class="bi bi-bullseye" aria-hidden="true"></i> Focus next</h3>
    <div class="row g-3 mb-3">
        @foreach ($feedback['focus_areas'] as $i => $f)
            <div class="col-md-6 col-xl-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="fw-semibold mb-1">{{ $i + 1 }}. {{ $f['area'] }}</div>
                    <p class="small text-body-secondary mb-2">{{ $f['why'] }}</p>
                    <p class="small mb-2"><strong>Try next:</strong> {{ $f['next_step'] }}</p>
                    <p class="small mb-0"><strong>Next level looks like:</strong> {{ $f['next_level'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif

@if (! empty($feedback['retro_questions']))
    <h3 class="h6 fw-semibold mb-2"><i class="bi bi-chat-dots" aria-hidden="true"></i> For your next retro</h3>
    <ul class="mb-2">
        @foreach ($feedback['retro_questions'] as $q)
            <li>{{ $q }}</li>
        @endforeach
    </ul>
@endif

<p class="small text-body-secondary mb-0">AI feedback based only on your team's scores (no names or comments). Treat it as a starting point for your team's own conversation.</p>
