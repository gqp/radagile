@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="mb-4">
                <h2 class="mb-1">{{ $assessment->title }}</h2>
                <p class="text-muted">
                    <i class="bi bi-people"></i> {{ $assessment->team->name }}
                    @if ($respondentType === 'external')
                        &mdash; <span class="badge bg-info text-dark">External Evaluator</span>
                    @endif
                </p>
                @if ($assessment->description)
                    <p>{{ $assessment->description }}</p>
                @endif
            </div>

            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i>
                Score each practice on a scale of <strong>0 (not doing it at all)</strong> to <strong>4 (fully embedded)</strong>. Read the descriptions below each question to help pick the right score.
            </div>

            <form method="POST" action="{{ route('user.assessments.responses.store', $assessment) }}">
                @csrf
                <input type="hidden" name="respondent_type" value="{{ $respondentType }}">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                @php $explainOffered = \App\Services\Ai\QuestionExplainer::offered(auth()->user()); @endphp
                @foreach ($assessment->questions as $index => $aq)
                @php $q = $aq->question; $existing = isset($existingResponses[$q->id]) ? (int) $existingResponses[$q->id] : null; @endphp
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light d-flex justify-content-between">
                        <strong>{{ $loop->iteration }}. {{ $q->text }}</strong>
                        <span class="badge bg-secondary">{{ $q->category->name ?? '—' }}</span>
                    </div>
                    <div class="card-body">

                        @if ($explainOffered)
                            {{-- AI: explain this question for my team --}}
                            <div class="mb-3">
                                <button type="button" class="btn btn-sm btn-outline-primary explain-btn"
                                        data-url="{{ route('user.assessments.questions.explain', [$assessment, $q]) }}"
                                        data-target="explain-{{ $q->id }}" aria-expanded="false" aria-controls="explain-{{ $q->id }}">
                                    <i class="bi bi-stars" aria-hidden="true"></i> What does this mean for my team?
                                </button>
                                <div id="explain-{{ $q->id }}" class="explain-panel mt-2" hidden aria-live="polite"></div>
                            </div>
                        @endif

                        {{-- Score radio buttons --}}
                        <div class="d-flex gap-2 flex-wrap mb-3">
                            @for ($i = 0; $i <= 4; $i++)
                            <div class="flex-fill text-center">
                                <input type="radio" class="btn-check score-radio"
                                       name="responses[{{ $q->id }}]"
                                       id="q{{ $q->id }}_s{{ $i }}"
                                       value="{{ $i }}"
                                       data-target="rubric-{{ $q->id }}"
                                       {{ $existing === $i ? 'checked' : '' }}
                                       required>
                                <label class="btn btn-outline-primary w-100" for="q{{ $q->id }}_s{{ $i }}">
                                    {{ $i }}
                                </label>
                            </div>
                            @endfor
                        </div>

                        {{-- Always-visible rubric --}}
                        <div id="rubric-{{ $q->id }}" class="rubric-list mb-3">
                            @for ($i = 0; $i <= 4; $i++)
                            <div class="rubric-row d-flex gap-2 p-2 border-bottom {{ $existing === $i ? 'bg-primary-subtle' : '' }}"
                                 data-score="{{ $i }}">
                                <span class="badge bg-secondary">{{ $i }}</span>
                                <span class="{{ $q->{'tip_' . $i} ? '' : 'text-muted fst-italic' }}">
                                    {{ $q->{'tip_' . $i} ?: 'No description provided.' }}
                                </span>
                            </div>
                            @endfor
                        </div>

                        {{-- Comment --}}
                        <div>
                            <label class="form-label small text-muted">Comment <span class="text-muted">(optional)</span></label>
                            <textarea name="comments[{{ $q->id }}]" class="form-control form-control-sm" rows="2"
                                      placeholder="Any context or notes..."></textarea>
                        </div>
                    </div>
                </div>
                @endforeach

                <div class="d-flex justify-content-between">
                    <a href="{{ route('user.assessments.show', $assessment) }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                    <button type="submit" class="btn btn-primary px-4">
                        Submit Responses <i class="bi bi-check-circle"></i>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // AI question explanation panels: fetch once per question, then toggle.
    (function () {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };

        function render(panel, data) {
            const e = data.explanation;
            const box = el('div', 'border rounded-3 p-3 bg-body-tertiary');
            box.append(el('p', 'mb-2', e.plain_meaning));
            const forTeam = el('p', 'mb-2');
            forTeam.append(el('strong', '', 'For your team: '), document.createTextNode(e.for_your_team));
            box.append(forTeam);

            const list = el('ul', 'list-unstyled mb-2 small');
            (e.levels || []).forEach((text, i) => {
                const li = el('li', 'd-flex gap-2 mb-1');
                li.append(el('span', 'badge bg-secondary align-self-start', String(i)), el('span', '', text));
                list.append(li);
            });
            box.append(el('div', 'small fw-semibold mb-1', 'What each score could look like:'), list);

            if ((e.ask_yourself || []).length) {
                box.append(el('div', 'small fw-semibold mb-1', 'Ask yourself:'));
                const ask = el('ul', 'small mb-2');
                e.ask_yourself.forEach(q => ask.append(el('li', '', q)));
                box.append(ask);
            }

            let note = 'AI explanation' + (data.context ? ' for ' + data.context + ' teams' : '') + '. It won\'t tell you which score to pick.';
            if (!data.shared && data.remaining !== null && data.remaining !== undefined) note += ' ' + data.remaining + ' AI uses left this month.';
            box.append(el('div', 'small text-body-secondary', note));
            panel.replaceChildren(box);
        }

        document.querySelectorAll('.explain-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                const panel = document.getElementById(btn.dataset.target);
                const open = !panel.hidden;
                if (open) { panel.hidden = true; btn.setAttribute('aria-expanded', 'false'); return; }
                panel.hidden = false;
                btn.setAttribute('aria-expanded', 'true');
                if (panel.dataset.loaded) return;

                panel.replaceChildren(el('div', 'small text-body-secondary', 'Thinking about your team…'));
                btn.disabled = true;
                try {
                    const res = await fetch(btn.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.error || (res.status === 429 ? 'Too many requests. Please wait a moment.' : 'Something went wrong. Please try again.'));
                    render(panel, data);
                    panel.dataset.loaded = '1';
                } catch (err) {
                    panel.replaceChildren(el('div', 'small text-danger', err.message));
                } finally {
                    btn.disabled = false;
                }
            });
        });
    })();

    document.querySelectorAll('.score-radio').forEach(function (radio) {
        radio.addEventListener('change', function () {
            const rubric = document.getElementById(this.dataset.target);
            if (!rubric) return;
            rubric.querySelectorAll('.rubric-row').forEach(function (row) {
                row.classList.toggle('bg-primary-subtle', row.dataset.score === radio.value);
            });
        });
    });
</script>
@endpush
