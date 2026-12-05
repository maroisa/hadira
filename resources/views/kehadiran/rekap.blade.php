@extends('layouts.app')
@section('title', 'Kehadiran · Hadira')
@section('heading', 'Kehadiran')
@section('subheading', 'Catatan kehadiran seluruh karyawan, dari tanggal 1 sampai hari ini.')

@section('content')
@include('partials.tab-admin', ['bagian' => 'kehadiran'])
<section class="card">
    <div class="card-head">
        <div>
            <h2>Periode {{ $periode }}</h2>
            <p>Jadwal yang belum berjalan ada di menu <a href="{{ route('penjadwalan.index') }}" class="tautan-teks">Jadwal</a>.</p>
        </div>
        <a href="{{ route('kehadiran.unduh', request()->query()) }}" class="btn btn-outline btn-sm">
            <x-icon name="download" :size="18" />Unduh CSV
        </a>
    </div>

    <dl class="rangkum-bulan">
        <div><dt><span class="titik-status hadir"></span>Hadir tepat waktu</dt><dd>{{ $ringkasan['hadir'] }}</dd></div>
        <div><dt><span class="titik-status telat"></span>Terlambat</dt><dd>{{ $ringkasan['terlambat'] }}</dd></div>
        <div><dt><span class="titik-status izin"></span>Izin, sakit, cuti</dt><dd>{{ $ringkasan['izin'] + $ringkasan['sakit'] + $ringkasan['cuti'] }}</dd></div>
        <div><dt><span class="titik-status alpa"></span>Tanpa keterangan</dt><dd>{{ $ringkasan['tanpa_keterangan'] }}</dd></div>
    </dl>

    @php
        $bulanIni = \Carbon\Carbon::createFromFormat('!Y-m', $bulan);
        $bulanSebelum = $bulanIni->copy()->subMonth()->format('Y-m');
        $bulanSesudah = $bulanIni->copy()->addMonth()->format('Y-m');
        $bisaMaju = $bulanSesudah <= now()->format('Y-m');
        $saringLain = array_filter(['status' => $status, 'pengguna_id' => $penggunaTerpilih]);
    @endphp
    <form class="filter-row" method="GET" action="{{ route('kehadiran.index') }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <nav class="nav-bulan" aria-label="Pilih bulan">
            <a href="{{ route('kehadiran.index', ['bulan' => $bulanSebelum] + $saringLain) }}" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" :size="18" /></a>
            <span>{{ $bulanLabel }}</span>
            @if ($bisaMaju)
                <a href="{{ route('kehadiran.index', ['bulan' => $bulanSesudah] + $saringLain) }}" aria-label="Bulan berikutnya"><x-icon name="chevron-right" :size="18" /></a>
            @else
                <span class="mati" aria-hidden="true"><x-icon name="chevron-right" :size="18" /></span>
            @endif
        </nav>
        <div class="control sm select wide">
            <select name="pengguna_id" aria-label="Karyawan">
                <option value="">Semua karyawan</option>
                @foreach ($penggunas as $k)
                    <option value="{{ $k->id }}" @selected($penggunaTerpilih === $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <div class="control sm select">
            <select name="status" aria-label="Status">
                <option value="">Semua status</option>
                <option value="hadir" @selected($status === 'hadir')>Hadir</option>
                <option value="terlambat" @selected($status === 'terlambat')>Terlambat</option>
                <option value="izin" @selected($status === 'izin')>Izin</option>
                <option value="sakit" @selected($status === 'sakit')>Sakit</option>
                <option value="cuti" @selected($status === 'cuti')>Cuti</option>
                <option value="tanpa-keterangan" @selected($status === 'tanpa-keterangan')>Tanpa keterangan</option>
                <option value="terjadwal" @selected($status === 'terjadwal')>Belum absen hari ini</option>
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <button type="submit" class="btn btn-teal btn-sm">Terapkan</button>
        @if (request()->hasAny(['bulan', 'status', 'pengguna_id']))
            <a href="{{ route('kehadiran.index') }}" class="btn btn-outline btn-sm">Atur ulang</a>
        @endif
        <span class="count">{{ $total }} catatan</span>
    </form>

    @if ($riwayat->isEmpty())
        <p class="kosong-teks">Tidak ada catatan yang cocok dengan saringan ini.</p>
    @else
        <div class="table-wrap">
            <table class="table row54">
                <colgroup><col style="width:22%"><col style="width:13%"><col style="width:9%"><col style="width:9%"><col style="width:14%"><col style="width:16%"><col></colgroup>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Tanggal</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                        <th>Lokasi</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $baris)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar">{{ $baris->pengguna->inisial }}</span>
                                    <div>
                                        <strong>{{ $baris->pengguna->nama }}</strong>
                                        <small>{{ $baris->pengguna->kode_karyawan }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="tgl-riwayat"><strong>{{ $baris->tanggal->translatedFormat('d M Y') }}</strong><small>{{ $baris->tanggal->translatedFormat('l') }}</small></span></td>
                            <td class="jam">{!! $baris->kehadiran?->waktu_masuk?->format('H:i') ?? '<span class="kosong">—</span>' !!}</td>
                            <td class="jam">
                                @if ($baris->lupa_absen_pulang)
                                    <span class="text-warn">Tidak absen</span>
                                @else
                                    {!! $baris->kehadiran?->waktu_keluar?->format('H:i') ?? '<span class="kosong">—</span>' !!}
                                @endif
                            </td>
                            <td><span class="badge badge-status {{ $baris->kelas_badge }}">{{ ucfirst(mb_strtolower($baris->status_tampil)) }}</span></td>
                            <td>
                                @if ($baris->kehadiran?->status_lokasi_masuk)
                                    <x-lokasi-absen :kehadiran="$baris->kehadiran" ringkas />
                                @else
                                    <span class="kosong">—</span>
                                @endif
                            </td>
                            <td class="cell-wrap">
                                @if ($baris->catatan_tambahan)
                                    {{ $baris->catatan_tambahan }}
                                @else
                                    <span class="kosong">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $riwayat->links() }}
    @endif
</section>
@endsection
