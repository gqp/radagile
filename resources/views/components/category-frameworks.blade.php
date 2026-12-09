@props(['category' => null])
{{-- Admin: which frameworks a practice (question category) is a default for. --}}
@php
    $frameworks = \App\Models\TeamFramework::cached();
    $selected = collect(old('frameworks', $category?->frameworks()->pluck('team_frameworks.id')->all() ?? []))->map(fn ($id) => (int) $id)->all();
@endphp
<fieldset class="mb-3">
    <legend class="form-label fs-6 mb-1">Default for frameworks</legend>
    <p class="form-text mt-0 mb-2">Teams on these frameworks get this practice by default. Leave all unticked if it applies to every framework. Teams can always add or remove it themselves.</p>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-1">
        @foreach ($frameworks as $framework)
            <div class="col">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="frameworks[]" value="{{ $framework->id }}"
                           id="framework-{{ $framework->id }}" @checked(in_array($framework->id, $selected))>
                    <label class="form-check-label" for="framework-{{ $framework->id }}">{{ $framework->name }}</label>
                </div>
            </div>
        @endforeach
    </div>
</fieldset>
