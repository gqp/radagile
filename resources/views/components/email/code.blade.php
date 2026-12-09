@props(['label' => 'Or use this invite code:'])

<p style="margin:0 0 8px; font-size:14px; color:#57505F;">{{ $label }}</p>
<p style="margin:0 0 24px;">
    <span style="display:inline-block; padding:10px 18px; background-color:#F7F3FB; border:1px solid #EFE6F8; border-radius:6px; font-size:16px; font-weight:700; letter-spacing:1px; color:#5B2A86;">
        {{ $slot }}
    </span>
</p>
