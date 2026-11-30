@props(['kehadiran', 'saat' => 'masuk'])
@php
    $info = $kehadiran?->infoLokasi($saat);
@endphp
@if ($info)
    <span class="lokasi-cell">
        <span class="badge {{ $info['kelas'] }}">{{ $info['label'] }}</span>
        @if ($info['peta'])
            <a href="{{ $info['peta'] }}" class="lokasi-peta" target="_blank" rel="noopener">
                <x-icon name="pin" :size="12" />Lihat peta
            </a>
        @endif
    </span>
@endif
