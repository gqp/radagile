@props(['team'])
@php($public = $team->type === 'public')
<span {{ $attributes->merge(['class' => 'badge ' . ($public ? 'bg-success-subtle text-success-emphasis' : 'bg-light text-dark border')]) }}
      title="{{ $public ? 'Public team' : 'Private team' }}">
    <i class="bi bi-{{ $public ? 'globe' : 'lock' }}"></i> {{ \App\Models\Team::TYPES[$team->type] ?? ucfirst((string) $team->type) }}
</span>
