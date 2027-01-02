@props([
    'framed' => false,
])

<svg
    {{ $attributes->merge(['viewBox' => '0 0 64 64', 'fill' => 'none', 'aria-hidden' => 'true']) }}
    xmlns="http://www.w3.org/2000/svg"
>
    @if ($framed)
        <rect x="2" y="2" width="60" height="60" rx="15" fill="#60B2AB" stroke="#1C1B1B" stroke-width="3.2" />
    @endif
    <g transform="rotate(-20 32 32)">
        <ellipse cx="32" cy="32" rx="24" ry="8" stroke="#1C1B1B" stroke-width="2.5" />
    </g>
    <path
        d="M32 12.5 L36.6 27.4 L49.5 32 L36.6 36.6 L32 51.5 L27.4 36.6 L14.5 32 L27.4 27.4 Z"
        fill="#FFD56C"
        stroke="#1C1B1B"
        stroke-width="3.1"
        stroke-linejoin="round"
    />
    <g transform="rotate(-20 32 32)">
        <path d="M 48.5 37.8 A 24 8 0 0 1 17 38.2" stroke="#60B2AB" stroke-width="5.8" stroke-linecap="butt" />
        <path d="M 54.4 34.8 A 24 8 0 0 1 9.6 34.8" stroke="#1C1B1B" stroke-width="2.55" stroke-linecap="round" />
        <circle cx="53.2" cy="28.3" r="4" fill="#FF7E67" stroke="#1C1B1B" stroke-width="2.1" />
    </g>
    <circle cx="15" cy="15.5" r="2.6" fill="#FFFBF4" stroke="#1C1B1B" stroke-width="1.6" />
</svg>
