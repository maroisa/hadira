@extends('layouts.app')
@section('title', 'Beranda Admin · Hadira')
@section('heading', $tanggal)

@section('content')
{{-- Urutan sesuai kebutuhan admin: yang perlu diputuskan dulu, lalu keadaan tim hari ini. --}}
<section class="card kotak-urusan">
    <div class="card-head">
        <div>
            <h2>Kotak urusan</h2>
        </div>
        @if ($ringkasan['pengajuan_menunggu'] > $pengajuanMenunggu->count())
            <a href="{{ route('pengajuan.index') }}" class="tautan-teks">Semua {{ $ringkasan['pengajuan_menunggu'] }} pengajuan</a>
        @endif
    </div>

    @foreach ($pengajuanMenunggu as $pengajuan)
        <div class="urusan">
            <span class="avatar">{{ $pengajuan->pengguna->inisial }}</span>
            <div class="urusan-isi">
                <strong>{{ $pengajuan->pengguna->nama }} mengajukan {{ mb_strtolower($pengajuan->jenis) }} {{ $pengajuan->jumlah_hari }} hari</strong>
                <small>{{ $pengajuan->label_tanggal }}. {{ $pengajuan->alasan }}</small>
            </div>
            @include('pengajuan._aksi', ['pengajuan' => $pengajuan])
        </div>
    @endforeach

    @if ($ringkasan['lokasi_belum_valid'] > 0)
        <a href="{{ route('kehadiran.index') }}" class="urusan urusan-tautan">
            <x-icon name="pin" :size="20" class="urusan-ikon warna-telat" />
            <div class="urusan-isi">
                <strong>{{ $ringkasan['lokasi_belum_valid'] }} absen hari ini lokasinya tidak terverifikasi</strong>
                <small>Izin lokasi ditolak atau sinyal GPS lemah.</small>
            </div>
            <x-icon name="chevron-right" :size="18" />
        </a>
    @endif
    @if ($ringkasan['lupa_pulang'] > 0)
        <a href="{{ route('kehadiran.index') }}" class="urusan urusan-tautan">
            <x-icon name="clock" :size="20" class="urusan-ikon warna-izin" />
            <div class="urusan-isi">
                <strong>{{ $ringkasan['lupa_pulang'] }} catatan tanpa absen pulang</strong>
                <small>Dalam 30 hari terakhir. Hubungi karyawannya untuk koreksi.</small>
            </div>
            <x-icon name="chevron-right" :size="18" />
        </a>
    @endif

    @if ($pengajuanMenunggu->isEmpty() && $ringkasan['lokasi_belum_valid'] === 0 && $ringkasan['lupa_pulang'] === 0)
        <p class="urusan-kosong">Tidak ada yang perlu ditindak. Pengajuan baru dan absen yang janggal akan muncul di sini.</p>
    @endif
</section>

<section class="card hari-ini">
    <div class="card-head">
        <div>
            <h2>Kehadiran tim hari ini</h2>
            @if ($ringkasan['terjadwal'] > 0)
                <p>{{ $ringkasan['terjadwal'] }} karyawan terjadwal.</p>
            @endif
        </div>
        <a href="{{ route('kehadiran.index') }}" class="tautan-teks">Rekap lengkap</a>
    </div>

    @if ($jadwalHariIni->isEmpty())
        <div class="kosong-teks">
            <p>Belum ada karyawan yang dijadwalkan hari ini.</p>
            <a href="{{ route('penjadwalan.create') }}" class="btn btn-outline btn-sm"><x-icon name="plus" :size="16" />Tugaskan jadwal</a>
        </div>
    @else
        <dl class="rangkum-bulan rangkum-tiga">
            <div><dt><span class="titik-status hadir"></span>Sudah absen</dt><dd>{{ $ringkasan['sudah_absen'] }}</dd></div>
            <div><dt><span class="titik-status izin"></span>Izin, sakit, cuti</dt><dd>{{ $ringkasan['izin_sakit'] }}</dd></div>
            <div><dt><span class="titik-status netral"></span>Belum absen</dt><dd>{{ $ringkasan['belum_absen'] }}</dd></div>
        </dl>

        <div class="table-wrap">
            <table class="table">
                <colgroup><col style="width:30%"><col style="width:20%"><col style="width:16%"><col style="width:14%"><col style="width:20%"></colgroup>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Jam kerja</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jadwalHariIni as $baris)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar">{{ $baris->pengguna->inisial }}</span>
                                    <div>
                                        <strong>{{ $baris->pengguna->nama }}</strong>
                                        <small>{{ $baris->pengguna->label_posisi }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $baris->jadwal->nama }}</td>
                            <td>
                                <div class="lokasi-cell">
                                    {{ $baris->kehadiran?->waktu_masuk?->format('H:i') ?? '—' }}
                                    <x-lokasi-absen :kehadiran="$baris->kehadiran" />
                                </div>
                            </td>
                            <td>{{ $baris->kehadiran?->waktu_keluar?->format('H:i') ?? '—' }}</td>
                            <td><span class="badge badge-status {{ $baris->kelas_badge }}">{{ ucfirst(mb_strtolower($baris->status_tampil)) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
