{{-- "N AI uses left this month" (nothing for unlimited users). --}}
@php($left = \App\Services\Ai\Ai::remaining(auth()->user()))
@if ($left !== null)
    <span {{ $attributes->merge(['class' => 'small']) }}>
        <i class="bi bi-stars" aria-hidden="true"></i>
        {{ $left }} AI {{ Str::plural('use', $left) }} left this month
    </span>
@endif
