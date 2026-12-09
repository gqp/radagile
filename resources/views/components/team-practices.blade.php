@props(['team' => null, 'frameworkSelect' => 'team_framework_id'])
{{--
    "Practices" checklist for team create/edit forms. Pre-ticks the selected
    framework's default practices (question categories tagged with it, plus
    untagged ones) and re-applies them when the framework changes, until the
    person ticks/unticks something themselves. Submitting the defaults (or
    nothing) stores nothing, so the team keeps following its framework.
--}}
@php
    $practiceCategories = \App\Models\QuestionCategory::with('frameworks:id')->orderBy('name')->get();
    $defaultsByFramework = \App\Models\TeamFramework::cached()->mapWithKeys(fn ($framework) => [
        $framework->id => $practiceCategories
            ->filter(fn ($c) => $c->frameworks->isEmpty() || $c->frameworks->contains('id', $framework->id))
            ->pluck('id')->values(),
    ]);
    $universal = $practiceCategories->filter(fn ($c) => $c->frameworks->isEmpty())->pluck('id')->values();
    $old = old('practices');
    $selected = collect($old ?? ($team ? $team->practiceIds() : []))->map(fn ($id) => (int) $id)->all();
    $following = $old === null && (! $team || $team->followsFrameworkPractices());
    $applyDefaultsOnLoad = $old === null && ! $team;
    $uid = 'practices-'.Str::random(6);
@endphp

<fieldset class="mb-4" id="{{ $uid }}"
          data-framework-select="{{ $frameworkSelect }}"
          data-defaults='@json($defaultsByFramework)'
          data-universal='@json($universal)'
          data-following="{{ $following ? '1' : '0' }}"
          data-apply-on-load="{{ $applyDefaultsOnLoad ? '1' : '0' }}">
    <legend class="form-label fw-semibold fs-6 mb-1">Practices</legend>
    <p class="form-text mt-0 mb-2">
        What your team actually does. We pre-select the usual practices for your framework; tick any your team does anyway (say, retrospectives on a Kanban team) and untick any it doesn't. Assessments draw their questions from these.
    </p>
    <div class="row row-cols-1 row-cols-sm-2 g-1">
        @foreach ($practiceCategories as $category)
            <div class="col">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="practices[]" value="{{ $category->id }}"
                           id="{{ $uid }}-{{ $category->id }}" @checked(in_array($category->id, $selected))>
                    <label class="form-check-label" for="{{ $uid }}-{{ $category->id }}">{{ $category->name }}</label>
                </div>
            </div>
        @endforeach
    </div>
    @error('practices')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    @error('practices.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</fieldset>

<script>
    (function () {
        var box = document.getElementById(@json($uid));
        var select = document.getElementById(box.dataset.frameworkSelect);
        var defaults = JSON.parse(box.dataset.defaults);
        var universal = JSON.parse(box.dataset.universal);
        var following = box.dataset.following === '1';
        var checks = box.querySelectorAll('input[name="practices[]"]');

        function applyDefaults() {
            var ids = (select && defaults[select.value]) || universal;
            checks.forEach(function (c) { c.checked = ids.indexOf(Number(c.value)) !== -1; });
        }

        checks.forEach(function (c) { c.addEventListener('change', function () { following = false; }); });
        if (select) select.addEventListener('change', function () { if (following) applyDefaults(); });
        if (box.dataset.applyOnLoad === '1') applyDefaults();
    })();
</script>
