@props(['size' => 36])
@php
    // ID unik supaya clipPath/gradien tidak bentrok bila logo tampil lebih dari sekali di satu halaman.
    $id = \Illuminate\Support\Str::random(6);
@endphp
{{-- Logo Hadira: monogram H (dua tiang + palang + kepala = orang yang hadir), dengan kilau yang menyapu dan titik yang berdenyut. --}}
<svg {{ $attributes->merge(['class' => 'logo-hadira']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" role="img" aria-label="Hadira">
    <defs>
        <clipPath id="logo-potong-{{ $id }}"><rect x="4" y="4" width="56" height="56" rx="10" /></clipPath>
        <linearGradient id="logo-kilap-{{ $id }}" x1="0" x2="1">
            <stop offset="0" stop-color="#FFFFFF" stop-opacity="0" />
            <stop offset=".5" stop-color="#FFFFFF" stop-opacity=".75" />
            <stop offset="1" stop-color="#FFFFFF" stop-opacity="0" />
        </linearGradient>
    </defs>
    <rect x="4" y="4" width="56" height="56" rx="10" fill="#FFF4EA" stroke="#EBDDCE" stroke-width="1.5" />
    <rect x="17" y="16" width="8" height="32" rx="2.5" fill="#116B78" />
    <rect x="39" y="16" width="8" height="32" rx="2.5" fill="#116B78" />
    <rect x="21" y="29" width="22" height="6.5" rx="2" fill="#F5963A" />
    <circle class="logo-denyut" cx="32" cy="19.5" r="4.2" fill="#F5963A" />
    <circle class="logo-kepala" cx="32" cy="19.5" r="4.2" fill="#F5963A" />
    <g clip-path="url(#logo-potong-{{ $id }})">
        <rect class="logo-sapuan" x="14" y="-10" width="18" height="84" fill="url(#logo-kilap-{{ $id }})" transform="skewX(-20)" />
    </g>
</svg>
