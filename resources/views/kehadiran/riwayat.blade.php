@extends('layouts.app')
@section('title', 'Riwayat Absensi · Hadira')
@section('heading', 'Riwayat Absensi')
@section('subheading', 'Lihat catatan kehadiran dan status pengajuan izin, sakit, atau cuti kamu.')

@section('head_action')
    <a href="{{ route('kehadiran.index', ['bulan' => $bulan, 'aksi' => $bukaFormIzin ? null : 'izin']) }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Ajukan izin / sakit / cuti
    </a>
@endsection

@section('content')
@if ($bukaFormIzin)
    <section class="card card-accent" style="margin-bottom:24px">
        <div class="card-head">
            <div>
                <h2>Ajukan izin, sakit, atau cuti</h2>
                <p>Pengajuan dikirim ke admin dan baru tercatat di riwayat setelah disetujui.</p>
            </div>
            <a href="{{ route('kehadiran.index', ['bulan' => $bulan]) }}" class="btn btn-outline btn-sm">
                <x-icon name="close" :size="16" />Tutup
            </a>
        </div>

        <form action="{{ route('kehadiran.izin') }}" method="POST">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="jenis-izin">Jenis pengajuan</label>
                    <div class="control">
                        <select id="jenis-izin" name="jenis" required>
                            <option value="Izin" @selected(old('jenis') === 'Izin')>Izin</option>
                            <option value="Sakit" @selected(old('jenis') === 'Sakit')>Sakit</option>
                            <option value="Cuti" @selected(old('jenis') === 'Cuti')>Cuti (bisa diajukan {{ max(0, $sisaCuti - $cutiMenunggu) }} hari)</option>
                        </select>
                        <x-icon name="chevron-down" :size="16" />
                    </div>
                    @error('jenis') <small class="field-error">{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="alasan-izin">Alasan</label>
                    <div class="control">
                        <input id="alasan-izin" type="text" name="alasan" maxlength="150" value="{{ old('alasan') }}" placeholder="Contoh: keperluan keluarga / surat dokter" required>
                    </div>
                    @error('alasan') <small class="field-error">{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="tanggal-mulai">Tanggal mulai</label>
                    <div class="control">
                        <input id="tanggal-mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', today()->toDateString()) }}" min="{{ today()->subDays(7)->toDateString() }}" required>
                    </div>
                    @error('tanggal_mulai') <small class="field-error">{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="tanggal-selesai">Tanggal selesai <span class="muted">(opsional)</span></label>
                    <div class="control">
                        <input id="tanggal-selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" min="{{ today()->subDays(7)->toDateString() }}">
                    </div>
                    @error('tanggal_selesai') <small class="field-error">{{ $message }}</small> @enderror
                </div>
            </div>
            <div class="form-actions">
                <small>Izin &amp; cuti untuk hari ini atau sesudahnya. Sakit boleh mundur maks. 7 hari. Maks. 14 hari per pengajuan.</small>
                <div class="group">
                    <a href="{{ route('kehadiran.index', ['bulan' => $bulan]) }}" class="btn btn-outline btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">Kirim pengajuan</button>
                </div>
            </div>
        </form>
    </section>
@endif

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
        <div class="stat-top">Izin, sakit &amp; cuti <x-icon name="file-check" :size="20" class="c-blue" /></div>
        <div class="stat-num">{{ $ringkasan['izin'] + $ringkasan['sakit'] + $ringkasan['cuti'] }}<small>hari</small></div>
        <div class="stat-bar bg-blue"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Tanpa keterangan <x-icon name="cal-x" :size="20" class="c-gray" /></div>
        <div class="stat-num">{{ $ringkasan['tanpa_keterangan'] }}<small>hari</small></div>
        <div class="stat-bar bg-gray"></div>
    </article>
</div>

@if ($pengajuans->isNotEmpty())
    <section class="card" style="margin-top:28px">
        <div class="card-head">
            <div>
                <h2>Pengajuan saya</h2>
                <p>Lima pengajuan terakhir beserta status persetujuannya.</p>
            </div>
            <span class="badge badge-nonaktif">Sisa cuti {{ $sisaCuti }} hari{{ $cutiMenunggu > 0 ? ' · '.$cutiMenunggu.' menunggu' : '' }}</span>
        </div>
        <div class="table-wrap">
            <table class="table row54">
                <thead><tr><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th class="col-aksi">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($pengajuans as $pengajuan)
                        <tr>
                            <td><strong>{{ $pengajuan->jenis }}</strong> <small class="muted">· {{ $pengajuan->jumlah_hari }} hari</small></td>
                            <td>{{ $pengajuan->label_tanggal }}</td>
                            <td>
                                {{ $pengajuan->alasan }}
                                @if ($pengajuan->catatan_admin)
                                    <small class="cell-sub">Admin: {{ $pengajuan->catatan_admin }}</small>
                                @endif
                            </td>
                            <td><span class="badge {{ $pengajuan->kelas_badge }}">{{ $pengajuan->label_status }}</span></td>
                            <td class="col-aksi">
                                @if ($pengajuan->masihMenunggu())
                                    <form action="{{ route('kehadiran.izin.batal', $pengajuan) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline btn-xs">Batalkan</button>
                                    </form>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

<section class="card" style="margin-top:28px">
    <div class="card-head">
        <div>
            <h2>Catatan kehadiran</h2>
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
            <table class="table row54">
                <colgroup><col style="width:25%"><col style="width:16%"><col style="width:16%"><col style="width:19%"><col style="width:24%"></colgroup>
                <thead><tr><th>Tanggal</th><th>Jam masuk</th><th>Jam pulang</th><th>Status</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @foreach ($riwayat as $baris)
                        <tr>
                            <td>{{ $baris->tanggal->translatedFormat('l, d M Y') }}</td>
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

<div class="info-bar" style="margin-top:24px">
    <span class="left"><x-icon name="help" :size="18" />Lihat jadwal kerja mendatang kamu pada halaman Jadwal Saya.</span>
    <a href="{{ route('penjadwalan.saya') }}">Lihat jadwal saya <x-icon name="arrow-right" :size="14" :stroke="2.2" /></a>
</div>
@endsection
