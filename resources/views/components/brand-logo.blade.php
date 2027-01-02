@props([
    'framed' => false,
])

<svg
    {{ $attributes->merge(['viewBox' => '0 0 64 64', 'fill' => 'none', 'aria-hidden' => 'true']) }}
    xmlns="http://www.w3.org/2000/svg"
>
    @if ($framed)
        <rect x="2" y="2" width="60" height="60" rx="15" fill="#FFD56C" stroke="#1C1B1B" stroke-width="3.2" />
    @endif
    <g transform="rotate(-20 32 32)">
        <ellipse cx="32" cy="32" rx="24.5" ry="7.8" stroke="#1C1B1B" stroke-width="2.5" />
    </g>
    <path
        d="M 41.5 19.5 C 39.5 14.5, 22.5 14.5, 21.2 22.5 C 20.5 27.8, 26.2 30.2, 32 32 C 37.8 33.8, 43.5 36.2, 42.8 41.5 C 41.5 49.5, 24.5 49.5, 22.5 44.5"
        stroke="#1C1B1B"
        stroke-width="7.2"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
    <g transform="rotate(-20 32 32)">
        <path d="M 46.5 38.3 A 24.5 7.8 0 0 1 17.5 38.3" stroke="#FFD56C" stroke-width="6" stroke-linecap="butt" />
        <path d="M 54.8 34.8 A 24.5 7.8 0 0 1 9.2 34.8" stroke="#1C1B1B" stroke-width="2.55" stroke-linecap="round" />
        <circle cx="53.6" cy="28.3" r="4" fill="#60B2AB" stroke="#1C1B1B" stroke-width="2.1" />
    </g>
    <path
        d="M13.5 11.5 L15 15.1 L18.6 16.6 L15 18.1 L13.5 21.7 L12 18.1 L8.4 16.6 L12 15.1 Z"
        fill="#FF7E67"
        stroke="#1C1B1B"
        stroke-width="1.5"
        stroke-linejoin="round"
    />
</svg>
