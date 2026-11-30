@extends('layouts.app')
@section('title', 'Rekap Kehadiran Tim · Hadira')
@section('heading', 'Rekap Kehadiran Tim')
@section('subheading', 'Pantau dan unduh laporan kehadiran seluruh karyawan.')

@section('content')
<div class="stats">
    <article class="card stat">
        <div class="stat-top">Hadir tepat waktu <x-icon name="cal-check" :size="20" class="c-green" /></div>
        <div class="stat-num">{{ $ringkasan['hadir'] }}<small>catatan</small></div>
        <div class="stat-bar bg-green"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Terlambat <x-icon name="clock" :size="20" class="c-amber" /></div>
        <div class="stat-num">{{ $ringkasan['terlambat'] }}<small>catatan</small></div>
        <div class="stat-bar bg-amber"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Izin, sakit &amp; cuti <x-icon name="file-check" :size="20" class="c-blue" /></div>
        <div class="stat-num">{{ $ringkasan['izin'] + $ringkasan['sakit'] + $ringkasan['cuti'] }}<small>catatan</small></div>
        <div class="stat-bar bg-blue"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Tanpa keterangan <x-icon name="cal-x" :size="20" class="c-gray" /></div>
        <div class="stat-num">{{ $ringkasan['tanpa_keterangan'] }}<small>catatan</small></div>
        <div class="stat-bar bg-gray"></div>
    </article>
</div>

<section class="card" style="margin-top:28px">
    <div class="card-head">
        <div>
            <h2>Catatan kehadiran seluruh tim</h2>
            <p>Periode {{ $periode }}</p>
        </div>
        <a href="{{ route('kehadiran.unduh', request()->query()) }}" class="btn btn-outline btn-sm">
            <x-icon name="download" :size="18" />Unduh laporan CSV
        </a>
    </div>

    <form class="filter-row" method="GET" action="{{ route('kehadiran.index') }}">
        <div class="control sm">
            <input type="month" name="bulan" value="{{ $bulan }}" aria-label="Bulan">
        </div>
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
                <option value="terjadwal" @selected($status === 'terjadwal')>Terjadwal</option>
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
        <div class="empty-state">
            <x-icon name="history" :size="28" />
            <h3>Tidak ada data kehadiran</h3>
            <p>Coba sesuaikan filter bulan, karyawan, atau status.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table row54">
                <colgroup><col style="width:24%"><col style="width:20%"><col style="width:13%"><col style="width:13%"><col style="width:15%"><col style="width:15%"></colgroup>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Tanggal</th>
                        <th>Jam masuk</th>
                        <th>Jam pulang</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $baris)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar {{ $loop->even ? 'tint' : '' }}">{{ $baris->pengguna->inisial }}</span>
                                    <div>
                                        <strong>{{ $baris->pengguna->nama }}</strong>
                                        <small>{{ $baris->pengguna->kode_karyawan }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $baris->tanggal->translatedFormat('d M Y') }}</td>
                            <td>{{ $baris->kehadiran?->waktu_masuk?->format('H:i') ?? '—' }}</td>
                            <td>
                                @if ($baris->lupa_absen_pulang)
                                    <span class="text-warn">Tidak absen</span>
                                @else
                                    {{ $baris->kehadiran?->waktu_keluar?->format('H:i') ?? '—' }}
                                @endif
                            </td>
                            <td><span class="badge {{ $baris->kelas_badge }}">{{ $baris->status_tampil }}</span></td>
                            <td>
                                <div class="lokasi-cell">
                                    {{ $baris->keterangan }}
                                    <x-lokasi-absen :kehadiran="$baris->kehadiran" />
                                </div>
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
