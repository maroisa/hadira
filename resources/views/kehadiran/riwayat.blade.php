@extends('layouts.app')
@section('title', 'Riwayat Absensi · Hadira')
@section('heading', 'Riwayat Absensi')
@section('subheading', 'Lihat catatan kehadiran dan status pengajuan izin, sakit, atau cuti kamu.')

@section('head_action')
    <a href="{{ route('dashboard', ['izin' => 'baru']) }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Ajukan izin / sakit / cuti
    </a>
@endsection

@section('content')
@if ($pengajuans->isNotEmpty())
    <section class="card" style="margin-bottom:20px">
        <div class="card-head">
            <div>
                <h2>Pengajuan saya</h2>
                <p>Lima pengajuan terakhir beserta status persetujuannya.</p>
            </div>
            <p class="sisa-cuti">Sisa cuti <strong>{{ $sisaCuti }} hari</strong>{{ $cutiMenunggu > 0 ? ', '.$cutiMenunggu.' menunggu persetujuan' : '' }}</p>
        </div>
        <div class="table-wrap">
            <table class="table row54">
                <colgroup><col style="width:17%"><col style="width:19%"><col><col style="width:15%"><col style="width:120px"></colgroup>
                <thead><tr><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th class="col-aksi">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($pengajuans as $pengajuan)
                        <tr>
                            <td><strong class="teks-kuat">{{ $pengajuan->jenis }}</strong><small class="cell-sub">{{ $pengajuan->jumlah_hari }} hari</small></td>
                            <td>{{ $pengajuan->label_tanggal }}</td>
                            <td class="cell-wrap">
                                {{ $pengajuan->alasan }}
                                @if ($pengajuan->catatan_admin)
                                    <small class="cell-sub">Admin: {{ $pengajuan->catatan_admin }}</small>
                                @endif
                            </td>
                            <td><span class="badge badge-status {{ $pengajuan->kelas_badge }}">{{ $pengajuan->label_status }}</span></td>
                            <td class="col-aksi">
                                @if ($pengajuan->masihMenunggu())
                                    <form action="{{ route('kehadiran.izin.batal', $pengajuan) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline btn-xs">Batalkan</button>
                                    </form>
                                @else
                                    <span class="kosong">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

<section class="card">
    <div class="card-head">
        <div>
            <h2>Catatan kehadiran</h2>
            <p>Periode {{ $periode }}</p>
        </div>
        <a href="{{ route('kehadiran.unduh', request()->query()) }}" class="btn btn-outline btn-sm">
            <x-icon name="download" :size="18" />Unduh laporan CSV
        </a>
    </div>

    <dl class="rangkum-bulan">
        <div><dt><span class="titik-status hadir"></span>Hadir</dt><dd>{{ $ringkasan['hadir'] }}</dd></div>
        <div><dt><span class="titik-status telat"></span>Terlambat</dt><dd>{{ $ringkasan['terlambat'] }}</dd></div>
        <div><dt><span class="titik-status izin"></span>Izin, sakit, cuti</dt><dd>{{ $ringkasan['izin'] + $ringkasan['sakit'] + $ringkasan['cuti'] }}</dd></div>
        <div><dt><span class="titik-status alpa"></span>Tanpa keterangan</dt><dd>{{ $ringkasan['tanpa_keterangan'] }}</dd></div>
    </dl>

    @php
        $bulanIni = \Carbon\Carbon::createFromFormat('!Y-m', $bulan);
        $bulanSebelum = $bulanIni->copy()->subMonth()->format('Y-m');
        $bulanSesudah = $bulanIni->copy()->addMonth()->format('Y-m');
        // Karyawan tidak bisa melihat bulan yang belum terjadi
        $bisaMaju = $bulanSesudah <= now()->format('Y-m');
    @endphp
    <form class="filter-row" method="GET" action="{{ route('kehadiran.index') }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <nav class="nav-bulan" aria-label="Pilih bulan">
            <a href="{{ route('kehadiran.index', array_filter(['bulan' => $bulanSebelum, 'status' => $status])) }}" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" :size="18" /></a>
            <span>{{ $bulanLabel }}</span>
            @if ($bisaMaju)
                <a href="{{ route('kehadiran.index', array_filter(['bulan' => $bulanSesudah, 'status' => $status])) }}" aria-label="Bulan berikutnya"><x-icon name="chevron-right" :size="18" /></a>
            @else
                <span class="mati" aria-hidden="true"><x-icon name="chevron-right" :size="18" /></span>
            @endif
        </nav>
        <div class="control sm select">
            <select name="status" aria-label="Status">
                <option value="">Semua status</option>
                <option value="hadir" @selected($status === 'hadir')>Hadir</option>
                <option value="terlambat" @selected($status === 'terlambat')>Terlambat</option>
                <option value="izin" @selected($status === 'izin')>Izin</option>
                <option value="sakit" @selected($status === 'sakit')>Sakit</option>
                <option value="cuti" @selected($status === 'cuti')>Cuti</option>
                <option value="tanpa-keterangan" @selected($status === 'tanpa-keterangan')>Tanpa keterangan</option>
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <button type="submit" class="btn btn-teal btn-sm">Terapkan</button>
        @if (request()->hasAny(['bulan', 'status']))
            <a href="{{ route('kehadiran.index') }}" class="btn btn-outline btn-sm">Atur ulang</a>
        @endif
        <span class="count">{{ $total }} catatan kehadiran</span>
    </form>

    @if ($riwayat->isEmpty())
        <div class="empty-state">
            <x-icon name="history" :size="28" />
            <h3>Belum ada catatan kehadiran</h3>
            <p>Tidak ditemukan data pada periode atau filter yang dipilih.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table row54 tabel-riwayat">
                <colgroup><col style="width:19%"><col style="width:12%"><col style="width:12%"><col style="width:16%"><col style="width:19%"><col></colgroup>
                <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Lokasi</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @foreach ($riwayat as $baris)
                        <tr>
                            <td>
                                <span class="tgl-riwayat">
                                    <strong>{{ $baris->tanggal->translatedFormat('d M Y') }}</strong>
                                    <small>{{ $baris->tanggal->translatedFormat('l') }}</small>
                                </span>
                            </td>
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
