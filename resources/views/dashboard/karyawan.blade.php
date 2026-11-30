@extends('layouts.app')
@section('title', 'Beranda · Hadira')
@section('heading', 'Beranda')
@section('subheading', 'Ringkasan aktivitas absensi kamu hari ini.')

@section('content')
<div class="dash-top">
    <section class="hero">
        <div class="hero-date">{{ $tanggal }}</div>
        <h2>Selamat {{ $salam }}, {{ $namaDepan }}</h2>
        <p>Jangan lupa absen pulang sebelum meninggalkan kantor.</p>
        <span class="hero-loc"><x-icon name="pin" :size="16" />{{ $lokasiKantor }}</span>
        <img class="hero-img" src="{{ asset('images/hero-karakter.png') }}" width="162" height="137" alt="">
    </section>

    <section class="card status-card">
        <div class="card-head">
            <div>
                <h2>Status hari ini</h2>
                <p>
                    @if ($hariIni?->jadwal)
                        {{ $hariIni->jadwal->nama }} · {{ $hariIni->jadwal->rentang_jam }} WIB
                    @else
                        Jam kerja standar {{ config('absensi.jam_kerja_default') }}
                    @endif
                </p>
            </div>
            @if ($hariIni)
                <span class="badge {{ $hariIni->kelas_badge }}">{{ $hariIni->status_tampil }}</span>
            @else
                <span class="badge badge-nonaktif">Belum terjadwal</span>
            @endif
        </div>

        @php
            $kehadiranHariIni = $hariIni?->kehadiran;
            $jamPulang = substr((string) $hariIni?->jadwal?->jam_pulang, 0, 5);
            $pulangAwal = $aksi === 'keluar' && $jamPulang !== '' && $jamSekarang < $jamPulang;
        @endphp

        <div class="absen-grid">
            {{-- Tombol sidik jari --}}
            <div class="absen-aksi">
                @if ($aksi === 'masuk' && $hariIni)
                    <form action="{{ route('kehadiran.masuk', $hariIni) }}" method="POST" data-absen>
                        @csrf
                        <input type="hidden" name="latitude">
                        <input type="hidden" name="longitude">
                        <input type="hidden" name="akurasi">
                        <button type="submit" class="absen-blob" aria-label="Absen masuk sekarang">
                            <x-blob-absen><x-icon name="fingerprint" :size="54" :stroke="1.6" /></x-blob-absen>
                        </button>
                    </form>
                    <div class="absen-aksi-teks">
                        <strong>Absen masuk</strong>
                        <small>Sentuh untuk presensi.</small>
                    </div>
                @elseif ($aksi === 'keluar' && $kehadiranHariIni)
                    @if ($pulangAwal)
                        {{-- Konfirmasi dulu bila pulang sebelum jam kerja selesai, supaya tidak tercatat karena salah klik --}}
                        <details class="konfirmasi-pulang">
                            <summary class="absen-blob absen-blob-out" aria-label="Absen pulang sekarang">
                                <x-blob-absen><x-icon name="fingerprint" :size="54" :stroke="1.6" /></x-blob-absen>
                            </summary>
                            <div class="konfirmasi-isi">
                                <p>Jam kerja selesai pukul <strong>{{ $jamPulang }} WIB</strong>. Yakin pulang lebih awal?</p>
                                <form action="{{ route('kehadiran.keluar', $kehadiranHariIni) }}" method="POST" data-absen>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="latitude">
                                    <input type="hidden" name="longitude">
                                    <input type="hidden" name="akurasi">
                                    <button type="submit" class="btn btn-teal btn-sm btn-block">Ya, catat pulang</button>
                                </form>
                            </div>
                        </details>
                    @else
                        <form action="{{ route('kehadiran.keluar', $kehadiranHariIni) }}" method="POST" data-absen>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                            <input type="hidden" name="akurasi">
                            <button type="submit" class="absen-blob absen-blob-out" aria-label="Absen pulang sekarang">
                                <x-blob-absen><x-icon name="fingerprint" :size="54" :stroke="1.6" /></x-blob-absen>
                            </button>
                        </form>
                    @endif
                    <div class="absen-aksi-teks">
                        <strong>Absen pulang</strong>
                        <small>{{ $pulangAwal ? 'Jam kerja selesai pukul '.$jamPulang.' WIB.' : 'Sentuh untuk presensi.' }}</small>
                    </div>
                @else
                    @php
                        [$ikonDiam, $judulDiam, $teksDiam] = match (true) {
                            $aksi === 'selesai' => ['check', 'Absensi hari ini selesai', 'Jam masuk dan pulang sudah tercatat.'],
                            $aksi === 'libur' && $hariIni !== null => ['file-check', 'Tercatat '.$hariIni->status->nama, 'Hari ini tidak perlu absen.'],
                            default => ['calendar', 'Tidak ada jadwal', 'Belum ada jadwal kerja untuk hari ini.'],
                        };
                    @endphp
                    <div class="absen-blob absen-blob-diam {{ $aksi === 'selesai' ? 'selesai' : '' }}" role="img" aria-label="{{ $judulDiam }}">
                        <x-blob-absen><x-icon :name="$ikonDiam" :size="44" :stroke="1.8" /></x-blob-absen>
                    </div>
                    <div class="absen-aksi-teks">
                        <strong>{{ $judulDiam }}</strong>
                        <small>{{ $teksDiam }}</small>
                    </div>
                @endif
            </div>
            {{-- Jam masuk & pulang, terisi otomatis setelah absen --}}
            <dl class="absen-waktu">
                <div class="absen-waktu-kolom {{ $kehadiranHariIni?->waktu_masuk ? 'terisi' : '' }}">
                    <dt>Jam masuk</dt>
                    <dd>
                        @if ($kehadiranHariIni?->waktu_masuk)
                            <strong>{{ $kehadiranHariIni->waktu_masuk->format('H:i') }}</strong>
                            <x-lokasi-absen :kehadiran="$kehadiranHariIni" />
                        @else
                            <span class="belum">Belum tercatat</span>
                        @endif
                    </dd>
                </div>
                <div class="absen-waktu-kolom {{ $kehadiranHariIni?->waktu_keluar ? 'terisi' : '' }}">
                    <dt>Jam pulang</dt>
                    <dd>
                        @if ($kehadiranHariIni?->waktu_keluar)
                            <strong>{{ $kehadiranHariIni->waktu_keluar->format('H:i') }}</strong>
                            <x-lokasi-absen :kehadiran="$kehadiranHariIni" saat="keluar" />
                        @else
                            <span class="belum">Belum tercatat</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>
    </section>
</div>

<div class="section-title">
    <h2>Ringkasan bulan ini</h2>
    <span>{{ $bulanLabel }}</span>
</div>
<div class="stats">
    <article class="card stat">
        <div class="stat-top">Hadir <x-icon name="cal-check" :size="20" class="c-green" /></div>
        <div class="stat-num">{{ $ringkasan['hadir'] }}<small>hari</small></div>
        <div class="stat-bar bg-green"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Terlambat <x-icon name="clock" :size="20" class="c-amber" /></div>
        <div class="stat-num">{{ $ringkasan['terlambat'] }}<small>hari</small></div>
        <div class="stat-bar bg-amber"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Izin &amp; sakit <x-icon name="file-check" :size="20" class="c-blue" /></div>
        <div class="stat-num">{{ $ringkasan['izin'] }}<small>hari</small></div>
        <div class="stat-bar bg-blue"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Sisa cuti <x-icon name="cal-heart" :size="20" class="c-gray" /></div>
        <div class="stat-num">{{ $ringkasan['sisa_cuti'] }}<small>hari</small></div>
        @if ($ringkasan['cuti_menunggu'] > 0)
            <small class="stat-note">{{ $ringkasan['cuti_menunggu'] }} hari menunggu persetujuan</small>
        @endif
        <div class="stat-bar bg-gray"></div>
    </article>
</div>

<section class="card" style="margin-top:28px">
    <div class="card-head">
        <div>
            <h2>Absensi terbaru</h2>
            <p>Catatan kehadiran terakhir kamu yang tersimpan.</p>
        </div>
        <a href="{{ route('kehadiran.index') }}" class="link-teal">Lihat semua riwayat <x-icon name="arrow-right" :size="14" :stroke="2.2" /></a>
    </div>

    @if ($terbaru->isEmpty())
        <div class="empty-state">
            <x-icon name="history" :size="28" />
            <h3>Belum ada catatan kehadiran</h3>
            <p>Riwayat absensi kamu akan tampil di sini setelah tercatat.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <colgroup><col style="width:28%"><col style="width:20%"><col style="width:20%"><col style="width:32%"></colgroup>
                <thead><tr><th>Tanggal</th><th>Jam masuk</th><th>Jam pulang</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($terbaru as $baris)
                        <tr>
                            <td>{{ $baris->tanggal->translatedFormat('l, d M Y') }}</td>
                            <td>{{ $baris->kehadiran?->waktu_masuk?->format('H:i') ?? '—' }}</td>
                            <td>{{ $baris->kehadiran?->waktu_keluar?->format('H:i') ?? '—' }}</td>
                            <td><span class="badge {{ $baris->kelas_badge }}">{{ $baris->status_tampil }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<div class="info-bar" style="margin-top:24px">
    <span class="left"><x-icon name="info" :size="18" />Berhalangan hadir hari ini atau besok? Kamu dapat mengajukan izin atau sakit secara langsung.</span>
    <a href="{{ route('kehadiran.index', ['aksi' => 'izin']) }}">Ajukan izin / sakit <x-icon name="arrow-right" :size="14" :stroke="2.2" /></a>
</div>

{{-- Satu-satunya JavaScript di aplikasi: mengambil lokasi GPS saat absen (lihat README, bagian Geolokasi). --}}
<script src="{{ asset('js/lokasi-absen.js') }}?v={{ @filemtime(public_path('js/lokasi-absen.js')) }}" defer></script>
@endsection
