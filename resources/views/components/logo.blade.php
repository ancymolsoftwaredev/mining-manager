@props(['size' => 40, 'subtitle' => true])
<span {{ $attributes->merge(['class' => 'logo']) }}>
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" aria-hidden="true">
        <defs>
            <linearGradient id="logo-gold" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#F3D9A4"/>
                <stop offset=".55" stop-color="#D2A86A"/>
                <stop offset="1" stop-color="#9C6A38"/>
            </linearGradient>
        </defs>
        <rect x="1" y="1" width="46" height="46" rx="13" fill="#2A1C13" stroke="url(#logo-gold)" stroke-width="1.5"/>
        <path d="M8 35 19 16l6 9 5-7 10 17Z" fill="url(#logo-gold)"/>
        <path d="m19 16 3.2 5.4-3.2-1.6-2.6 2.2Z M30 18l2.8 4.8-2.8-1.3-2 1.6Z" fill="#FFF3DA" opacity=".85"/>
        <path d="M8 35h32" stroke="#F3D9A4" stroke-width="1.5" stroke-linecap="round"/>
    </svg>
    <span class="logo-text">
        <strong>{{ config('app.name') }}</strong>
        @if ($subtitle)<small>Mining Management</small>@endif
    </span>
</span>
