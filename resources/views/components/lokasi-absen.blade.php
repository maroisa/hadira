@props(['kehadiran', 'saat' => 'masuk', 'ringkas' => false])
@php
    $info = $kehadiran?->infoLokasi($saat);
    // Ikon & teks versi ringkas, ditentukan dari jenis lokasi
    [$ikonRingkas, $labelRingkas] = match ($info['kelas'] ?? null) {
        'badge-hadir' => ['gedung', $info['label']],
        'badge-izin' => ['rumah', 'Dari rumah'],
        default => ['alert', $info['label'] ?? ''],
    };
@endphp
@if ($info && $ringkas)
    {{-- Versi tabel: satu baris teks berikon, bukan badge kedua di samping badge status --}}
    <span @class(['lokasi-ringkas', 'perlu-cek' => $ikonRingkas === 'alert'])>
        <x-icon :name="$ikonRingkas" :size="15" />
        @if ($info['peta'])
            <a href="{{ $info['peta'] }}" target="_blank" rel="noopener" title="Lihat titik absen di peta">{{ $labelRingkas }}</a>
        @else
            <span>{{ $labelRingkas }}</span>
        @endif
    </span>
@elseif ($info)
    <span class="lokasi-cell">
        <span class="badge {{ $info['kelas'] }}">{{ $info['label'] }}</span>
        @if ($info['peta'])
            <a href="{{ $info['peta'] }}" class="lokasi-peta" target="_blank" rel="noopener">
                <x-icon name="pin" :size="12" />Lihat peta
            </a>
        @endif
    </span>
@endif
