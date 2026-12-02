{{-- Decorative illustration: a rack of ASIC miners with spinning fans. Pure SVG, no image files. --}}
<svg {{ $attributes->merge(['class' => 'rig-art']) }} viewBox="0 0 440 260" aria-hidden="true">
    <defs>
        <radialGradient id="rig-glow" cx=".55" cy=".45" r=".6">
            <stop offset="0" stop-color="#E8B86A" stop-opacity=".55"/>
            <stop offset=".5" stop-color="#B9824B" stop-opacity=".18"/>
            <stop offset="1" stop-color="#B9824B" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="rig-body" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#4A3426"/>
            <stop offset="1" stop-color="#1E140E"/>
        </linearGradient>
        <linearGradient id="rig-ring" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#F6DFAE"/>
            <stop offset="1" stop-color="#A7713E"/>
        </linearGradient>
    </defs>

    <ellipse cx="250" cy="130" rx="210" ry="130" fill="url(#rig-glow)"/>

    @foreach ([[150, 36], [150, 106], [150, 176]] as $i => [$x, $y])
        <g transform="translate({{ $x }} {{ $y }})">
            <rect width="250" height="58" rx="9" fill="url(#rig-body)" stroke="#6B4A33"/>
            <rect x="8" y="8" width="62" height="42" rx="5" fill="#1A110B" stroke="#5A3E2B"/>
            @foreach ([0, 1, 2, 3] as $row)
                <rect x="14" y="{{ 13 + $row * 9 }}" width="50" height="4" rx="2" fill="#3B2A1E"/>
            @endforeach
            <circle cx="84" cy="16" r="2.6" class="led" style="animation-delay: {{ $i * .4 }}s" fill="#9FD08A"/>
            <circle cx="84" cy="27" r="2.6" class="led" style="animation-delay: {{ $i * .4 + .7 }}s" fill="#E8B86A"/>

            @foreach ([140, 205] as $fx)
                <circle cx="{{ $fx }}" cy="29" r="24" fill="#140D09" stroke="url(#rig-ring)" stroke-width="2.4"/>
                <g class="fan" style="animation-duration: {{ 1.6 + $i * .35 }}s">
                    @foreach ([0, 72, 144, 216, 288] as $deg)
                        <path d="M{{ $fx }} 29 q5 -9 0 -19 q-9 4 0 19" fill="#C28F57" opacity=".85" transform="rotate({{ $deg }} {{ $fx }} 29)"/>
                    @endforeach
                    <circle cx="{{ $fx }}" cy="29" r="4.5" fill="#F3D9A4"/>
                </g>
            @endforeach
        </g>
    @endforeach

    {{-- floating "coins" --}}
    <g class="float">
        <circle cx="96" cy="70" r="20" fill="url(#rig-ring)"/>
        <circle cx="96" cy="70" r="14" fill="none" stroke="#7A4F2A" stroke-width="1.5"/>
        <text x="96" y="76" text-anchor="middle" font-size="16" font-weight="700" fill="#5A3A1E" font-family="Georgia, serif">₿</text>
    </g>
    <g class="float" style="animation-delay: -2s">
        <circle cx="70" cy="180" r="12" fill="url(#rig-ring)" opacity=".8"/>
    </g>
</svg>
