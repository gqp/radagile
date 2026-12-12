{{--
    AI clarity check for the question form (admins). Reads the form's current
    fields (#text, #category_id, #tip_0..4), so unsaved edits are checked.
    Suggestions only fill the fields; nothing is saved until the form is.
--}}
@if (\App\Services\Ai\ClarityCheck::offered(auth()->user()))
    <div class="card shadow-sm mt-4" id="clarity-check" data-url="{{ route('admin.questions.clarity-check') }}">
        <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <strong><i class="bi bi-stars" aria-hidden="true"></i> Clarity check</strong>
            <button type="button" class="btn btn-sm btn-outline-primary" id="clarity-btn">
                <i class="bi bi-search" aria-hidden="true"></i> Check this question
            </button>
        </div>
        <div class="card-body">
            <p class="small text-body-secondary mb-0" id="clarity-intro">Checks the wording above, including unsaved changes, for things that make people unsure how to answer: vague words, two questions in one, framework-only terms, or a scoring guide that doesn't climb evenly. Suggestions only fill in the form; you choose whether to save.</p>
            <div id="clarity-result" aria-live="polite"></div>
        </div>
    </div>

    @push('scripts')
    <script>
    (function () {
        const card = document.getElementById('clarity-check');
        const btn = document.getElementById('clarity-btn');
        const out = document.getElementById('clarity-result');
        const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
        const field = id => document.getElementById(id);
        const verdicts = {
            clear: ['bg-success', 'Clear'],
            could_be_clearer: ['bg-warning text-dark', 'Could be clearer'],
            unclear: ['bg-danger', 'Unclear'],
        };

        function fill(id, value) {
            const f = field(id);
            if (!f) return;
            f.value = value;
            f.dispatchEvent(new Event('input', { bubbles: true }));
            f.classList.add('border-success');
        }

        function render(d) {
            const wrap = el('div', 'mt-3');
            const [cls, label] = verdicts[d.verdict] || verdicts.could_be_clearer;
            const head = el('div', 'd-flex align-items-center gap-2 mb-2');
            head.append(el('span', 'badge ' + cls, label), el('span', 'small', d.note));
            wrap.append(head);

            if ((d.issues || []).length) {
                const ul = el('ul', 'small mb-3');
                d.issues.forEach(i => {
                    const li = el('li');
                    li.append(el('strong', '', i.label + ': '), document.createTextNode(i.detail));
                    ul.append(li);
                });
                wrap.append(ul);
            }

            const textChanged = d.suggested_text.trim() !== field('text').value.trim();
            const box = el('div', 'border rounded-3 p-3 bg-body-tertiary');
            box.append(el('div', 'small fw-semibold mb-1', textChanged ? 'Suggested wording' : 'Wording (no change suggested)'));
            box.append(el('p', 'mb-2', d.suggested_text));
            const ol = el('ul', 'list-unstyled small mb-3');
            (d.suggested_tips || []).forEach((t, i) => {
                const li = el('li', 'd-flex gap-2 mb-1');
                li.append(el('span', 'badge bg-secondary align-self-start', String(i)), el('span', '', t));
                ol.append(li);
            });
            box.append(el('div', 'small fw-semibold mb-1', 'Suggested scoring guide'), ol);

            const actions = el('div', 'd-flex flex-wrap gap-2');
            if (textChanged) {
                const useText = el('button', 'btn btn-sm btn-primary', 'Use this wording');
                useText.type = 'button';
                useText.addEventListener('click', () => { fill('text', d.suggested_text); useText.disabled = true; useText.textContent = 'Wording filled in'; });
                actions.append(useText);
            }
            const useTips = el('button', 'btn btn-sm btn-outline-primary', 'Use this scoring guide');
            useTips.type = 'button';
            useTips.addEventListener('click', () => { (d.suggested_tips || []).forEach((t, i) => fill('tip_' + i, t)); useTips.disabled = true; useTips.textContent = 'Scoring guide filled in'; });
            actions.append(useTips);
            box.append(actions, el('div', 'small text-body-secondary mt-2', 'Filled-in fields are outlined in green. Review them, then save the question.'));
            wrap.append(box);
            out.replaceChildren(wrap);
        }

        btn.addEventListener('click', async () => {
            const text = field('text').value.trim();
            if (text.length < 5) { out.replaceChildren(el('div', 'small text-danger mt-2', 'Write the question first.')); return; }
            const cat = field('category_id');
            const body = {
                text,
                category: cat && cat.selectedIndex > 0 ? cat.options[cat.selectedIndex].text.trim() : null,
                tips: [0, 1, 2, 3, 4].map(i => field('tip_' + i)?.value ?? ''),
            };
            btn.disabled = true;
            out.replaceChildren(el('div', 'small text-body-secondary mt-2', 'Checking…'));
            try {
                const res = await fetch(card.dataset.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.error || data.message || 'Something went wrong. Please try again.');
                render(data);
                btn.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Check again';
            } catch (err) {
                out.replaceChildren(el('div', 'small text-danger mt-2', err.message));
            } finally {
                btn.disabled = false;
            }
        });
    })();
    </script>
    @endpush
@endif
