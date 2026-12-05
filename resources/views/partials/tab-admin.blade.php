{{-- Tab halaman admin. Sidebar admin cukup 4 menu; halaman yang masih satu urusan digabung jadi tab di sini.
     $bagian: 'jadwal' (jadwal karyawan + jam kerja) atau 'kehadiran' (rekap + pengajuan izin). --}}
@php
    $daftarTab = match ($bagian) {
        'jadwal' => [
            ['penjadwalan.*', 'Jadwal karyawan', route('penjadwalan.index'), null],
            ['jadwal.*', 'Jam kerja', route('jadwal.index'), null],
        ],
        'kehadiran' => [
            ['kehadiran.*', 'Rekap', route('kehadiran.index'), null],
            ['pengajuan.*', 'Pengajuan izin', route('pengajuan.index'), \App\Models\PengajuanIzin::query()->where('status', \App\Models\PengajuanIzin::MENUNGGU)->count()],
        ],
    };
@endphp
<nav class="tab-halaman" aria-label="Bagian halaman">
    @foreach ($daftarTab as [$pola, $label, $url, $jumlah])
        @php($aktif = request()->routeIs($pola))
        <a href="{{ $url }}" @class(['aktif' => $aktif]) @if ($aktif) aria-current="page" @endif>
            {{ $label }}
            @if ($jumlah)
                <span class="tab-jumlah" aria-label="{{ $jumlah }} menunggu">{{ $jumlah }}</span>
            @endif
        </a>
    @endforeach
</nav>
