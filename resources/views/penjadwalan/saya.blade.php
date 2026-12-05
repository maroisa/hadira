@extends('layouts.app')
@section('title', 'Jadwal Saya · Hadira')
@section('heading', 'Jadwal Saya')
@section('subheading', $shiftBerikutnya
    ? 'Mulai besok. Semua di '.config('absensi.lokasi_kantor', 'Kantor Pusat').', kecuali yang ditandai WFH.'
    : 'Jadwal kerja yang sudah ditugaskan admin untukmu.')

@section('head_action')
    <a href="{{ route('dashboard', ['izin' => 'baru']) }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Ajukan izin / sakit / cuti
    </a>
@endsection

@php
    $lokasiKantor = config('absensi.lokasi_kantor', 'Kantor Pusat');
    $jamDari = fn (?string $jam): string => substr((string) $jam, 0, 5);
    $lamaDari = function (int $menit): string {
        $jam = intdiv($menit, 60);
        $sisa = $menit % 60;

        return $jam.' jam'.($sisa ? ' '.$sisa.' mnt' : '');
    };
    $kapan = function (\Carbon\CarbonInterface $tanggal): string {
        $selisih = (int) today()->diffInDays($tanggal);

        return $selisih === 1 ? 'besok' : $selisih.' hari lagi';
    };
    // Tanggal yang punya baris di rel: di kalender jadi tautan untuk membuka detailnya
    $tanggalBaris = collect($pekan)->flatMap(fn (array $p): array => $p['hari'])
        ->filter(fn (array $h): bool => $h['jadwal'] !== null || $h['menunggu'] !== null)
        ->map(fn (array $h): string => $h['tanggal']->toDateString())
        ->flip();
    $tanggalDipilih = $shiftBerikutnya?->tanggal?->toDateString();
@endphp

@section('content')
@forelse ($pekan as $satuPekan)
    <section class="pekan">
        <h2 class="pekan-judul">{{ $satuPekan['judul'] }} <span>{{ $satuPekan['rentang'] }}</span></h2>
        <div class="pekan-isi">
            <ol class="rel">
                @foreach ($satuPekan['hari'] as $hari)
                    @php
                        $jadwal = $hari['jadwal'];
                        $statusNama = $jadwal?->status?->nama;
                        $tidakHadir = $jadwal && in_array($statusNama, \App\Models\PenjadwalanPengguna::STATUS_TIDAK_HADIR, true);
                        $dariRumah = $statusNama === 'Hadir (dari rumah)';
                        $berikutnya = $jadwal && $shiftBerikutnya && $jadwal->is($shiftBerikutnya);
                    @endphp

                    @if ($jadwal || $hari['menunggu'])
                        <li class="rel-hari" id="hari-{{ $hari['tanggal']->toDateString() }}">
                            {{-- Satu hari = satu <details>. Atribut name yang sama membuat hanya satu yang terbuka (tanpa JavaScript). --}}
                            <details class="hari" name="jadwal-hari" @if ($berikutnya) open @endif>
                                <summary aria-label="{{ $hari['tanggal']->translatedFormat('l, j F') }}, lihat detail">
                                    {{-- Tampilan ringkas (saat tertutup) --}}
                                    <div class="tiket-tipis {{ $tidakHadir ? 'tiket-tidak-hadir '.($statusNama === 'Cuti' ? 'tiket-cuti' : 'tiket-izin') : '' }}">
                                        <div class="tt-tanggal">
                                            <small>{{ $hari['tanggal']->translatedFormat('D') }}</small>
                                            <b>{{ $hari['tanggal']->format('j') }}</b>
                                            <small>{{ $hari['tanggal']->translatedFormat('M') }}</small>
                                        </div>
                                        <div class="tt-shift">
                                            @if ($jadwal && ! $tidakHadir)
                                                <strong>
                                                    {{ $jamDari($jadwal->jadwal->jam_masuk) }} – {{ $jamDari($jadwal->jadwal->jam_pulang) }}
                                                    @if ($dariRumah)
                                                        <span class="chip-wfh"><x-icon name="rumah" :size="13" :stroke="2.2" />WFH</span>
                                                    @endif
                                                </strong>
                                                {{-- Nama shift hanya ditulis bila berbeda dari shift yang biasa dipakai --}}
                                                @if ($jadwal->jadwal_id !== $shiftUmum)
                                                    <small>{{ $jadwal->jadwal->nama }}</small>
                                                @endif
                                            @elseif ($tidakHadir)
                                                <strong>{{ $statusNama }}</strong>
                                                <small>Tidak perlu absen</small>
                                            @else
                                                <strong>Belum ada jadwal</strong>
                                                <small>Ada pengajuan {{ mb_strtolower($hari['menunggu']->jenis) }}</small>
                                            @endif
                                        </div>
                                        <div class="tt-ket">{{ $jadwal?->catatan }}</div>
                                        <div class="tt-cap">
                                            @if ($tidakHadir)
                                                <span class="stempel-mini {{ $statusNama === 'Cuti' ? 'cuti' : 'izin' }}" title="{{ $statusNama }} disetujui"><span class="sr-only">{{ $statusNama }} disetujui</span></span>
                                            @elseif ($hari['menunggu'])
                                                <span class="stempel-mini menunggu" title="Pengajuan {{ mb_strtolower($hari['menunggu']->jenis) }} menunggu persetujuan"><span class="sr-only">Pengajuan menunggu persetujuan</span></span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Tampilan lengkap (saat dipilih) --}}
                                    <div class="shift-berikut hari-lengkap">
                                        @if ($jadwal && ! $tidakHadir)
                                            @php
                                                $menitKerja = (int) \Carbon\Carbon::parse($jadwal->jadwal->jam_masuk)->diffInMinutes(\Carbon\Carbon::parse($jadwal->jadwal->jam_pulang));
                                            @endphp
                                            <div class="sb-info">
                                                <div class="sb-label">{{ $berikutnya ? 'Berikutnya' : $hari['tanggal']->translatedFormat('l') }}, {{ $kapan($hari['tanggal']) }}</div>
                                                <div class="sb-tanggal">{{ $hari['tanggal']->translatedFormat('l, j F') }}</div>
                                                <div class="rute {{ $dariRumah ? 'rute-rumah' : '' }}">
                                                    <span class="rute-titik"><x-icon name="rumah" :size="20" /></span>
                                                    <span class="rute-garis" aria-hidden="true"><i></i></span>
                                                    <span class="rute-titik tujuan"><x-icon :name="$dariRumah ? 'rumah' : 'gedung'" :size="20" /></span>
                                                    <span class="rute-teks">{{ $dariRumah ? 'Kerja dari rumah (WFH)' : $lokasiKantor }}</span>
                                                </div>
                                                <p class="sb-aturan">
                                                    <x-icon name="pin" :size="15" />
                                                    {{ $dariRumah ? 'Absen dari rumah, lokasi tetap dicatat.' : 'Absen dalam radius '.config('absensi.radius_meter', 50).' m dari titik kantor.' }}
                                                </p>
                                            </div>
                                            <div class="sb-jam">
                                                <div class="sb-label">Jam kerja</div>
                                                <div class="sb-tanggal">{{ $jamDari($jadwal->jadwal->jam_masuk) }} – {{ $jamDari($jadwal->jadwal->jam_pulang) }}</div>
                                                <p>{{ $jadwal->jadwal->nama }}, {{ $lamaDari($menitKerja) }}</p>
                                                @if ($jadwal->catatan)
                                                    <p class="sb-catatan">{{ $jadwal->catatan }}</p>
                                                @endif
                                            </div>
                                        @elseif ($tidakHadir)
                                            <div class="sb-info">
                                                <div class="sb-label">{{ $statusNama }} disetujui</div>
                                                <div class="sb-tanggal">{{ $hari['tanggal']->translatedFormat('l, j F') }}</div>
                                                <p class="sb-aturan"><x-icon name="check" :size="15" />Tidak perlu absen di hari ini.</p>
                                            </div>
                                            <div class="sb-jam">
                                                <div class="sb-label">Keterangan</div>
                                                <p class="sb-ket-besar">{{ $jadwal->catatan ?: 'Tanpa catatan' }}</p>
                                            </div>
                                        @else
                                            <div class="sb-info">
                                                <div class="sb-label">Pengajuan {{ mb_strtolower($hari['menunggu']->jenis) }} menunggu</div>
                                                <div class="sb-tanggal">{{ $hari['tanggal']->translatedFormat('l, j F') }}</div>
                                                <p class="sb-aturan"><x-icon name="clock" :size="15" />Menunggu keputusan admin. Belum ada jadwal kerja di hari ini.</p>
                                            </div>
                                            <div class="sb-jam">
                                                <div class="sb-label">Alasan</div>
                                                <p class="sb-ket-besar">{{ $hari['menunggu']->alasan }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </summary>
                            </details>
                        </li>
                    @else
                        <li class="rel-hari rel-libur">
                            <span>{{ $hari['tanggal']->translatedFormat('D j') }}</span>, libur
                        </li>
                    @endif
                @endforeach
            </ol>

            {{-- Kolom kanan: ringkasan pekan (+ kalender bulan di pekan pertama) --}}
            @php $ringkas = $satuPekan['ringkasan']; @endphp
            <aside class="ringkas-pekan" aria-label="Ringkasan {{ mb_strtolower($satuPekan['judul']) }}">
                <div class="ringkas-angka">
                    <div><b>{{ $ringkas['kerja'] }}</b><span>hari kerja</span></div>
                    <div><b>{{ str_replace('.', ',', (string) round($ringkas['menit'] / 60, 1)) }}</b><span>jam kerja</span></div>
                    @if ($ringkas['tidak_hadir'] > 0)
                        <div class="izin"><b>{{ $ringkas['tidak_hadir'] }}</b><span>izin/cuti</span></div>
                    @elseif ($ringkas['wfh'] > 0)
                        <div class="wfh"><b>{{ $ringkas['wfh'] }}</b><span>hari WFH</span></div>
                    @endif
                </div>

                @if ($loop->first)
                    @php
                        $bulanKalender = $kalender['bulan'];
                        $kosongAwal = $bulanKalender->dayOfWeekIso - 1;
                    @endphp
                    <div class="kal-mini" aria-label="Kalender {{ $bulanKalender->translatedFormat('F Y') }}">
                        <div class="kal-judul">{{ $bulanKalender->translatedFormat('F Y') }}</div>
                        <div class="kal-hari" aria-hidden="true"><i>S</i><i>S</i><i>R</i><i>K</i><i>J</i><i>S</i><i>M</i></div>
                        <div class="kal-isi">
                            {{-- Sel awal diisi tanggal bulan sebelumnya (pudar), supaya "hari ini" tetap terlihat --}}
                            @for ($i = $kosongAwal; $i > 0; $i--)
                                @php $tglLalu = $bulanKalender->copy()->subDays($i); @endphp
                                <span class="lalu {{ $tglLalu->isToday() ? 'kini' : '' }}" @if ($tglLalu->isToday()) title="Hari ini" @endif>{{ $tglLalu->day }}</span>
                            @endfor
                            @for ($tgl = $bulanKalender->copy(); $tgl->month === $bulanKalender->month; $tgl->addDay())
                                @php
                                    $jenis = $kalender['tanda'][$tgl->toDateString()] ?? null;
                                    $kelasHari = trim(($tgl->isToday() ? 'kini ' : '').($tgl->lt(today()) ? 'lalu ' : '').($jenis ?? ''));
                                @endphp
                                @php
                                    $kunciTgl = $tgl->toDateString();
                                    $judulTgl = $jenis ? ['kerja' => 'Kerja di kantor', 'wfh' => 'Kerja dari rumah', 'cuti' => 'Cuti', 'izin' => 'Izin/sakit', 'menunggu' => 'Pengajuan menunggu'][$jenis] : null;
                                @endphp
                                @if ($tanggalBaris->has($kunciTgl))
                                    <a href="#hari-{{ $kunciTgl }}" data-tanggal="{{ $kunciTgl }}" class="{{ $kelasHari }} {{ $kunciTgl === $tanggalDipilih ? 'dipilih' : '' }}" title="{{ $judulTgl }}">{{ $tgl->day }}</a>
                                @else
                                    <span class="{{ $kelasHari }}" @if ($tgl->isToday()) title="Hari ini" @endif>{{ $tgl->day }}</span>
                                @endif
                            @endfor
                        </div>
                        <div class="kal-legenda">
                            <span><i class="kerja"></i>kerja</span>
                            <span><i class="wfh"></i>WFH</span>
                            <span><i class="cuti"></i>cuti/izin</span>
                            <span><i class="kosong"></i>belum ada</span>
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </section>
@empty
    <section class="card jadwal-kosong">
        <h2>Belum ada jadwal mendatang</h2>
        <p>Admin belum membuat jadwal kerjamu untuk hari-hari ke depan. Begitu dibuat, jadwalnya langsung muncul di sini. Kalau seharusnya kamu sudah punya jadwal, kabari <a href="mailto:hr@hadira.id">hr@hadira.id</a>.</p>
        <a href="{{ route('kehadiran.index') }}" class="btn btn-outline btn-sm">Lihat riwayat absensi</a>
    </section>
@endforelse

{{-- Animasi ganti detail, penanda yang meluncur di rel, dan kalender yang bisa diklik. Tanpa JS semuanya tetap berfungsi. --}}
<script src="{{ asset('js/jadwal-saya.js') }}?v={{ @filemtime(public_path('js/jadwal-saya.js')) }}" defer></script>
@endsection
