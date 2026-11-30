@extends('layouts.app')
@section('title', 'Detail Karyawan · Hadira')
@section('heading', 'Detail Karyawan')
@section('subheading', 'Ringkasan profil dan riwayat kehadiran anggota tim.')

@section('head_action')
    <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">
        <x-icon name="arrow-left" :size="16" />Kembali
    </a>
@endsection

@section('content')
<div class="profile-grid">
    <div class="stack">
        <section class="card profile-card">
            <span class="avatar lg">{{ $pengguna->inisial }}</span>
            <h2>{{ $pengguna->nama }}</h2>
            <p class="role">{{ $pengguna->label_posisi }}</p>
            <p class="idk">ID Karyawan: {{ $pengguna->kode_karyawan }}</p>
            <span class="badge {{ $pengguna->aktif ? 'badge-hadir' : 'badge-nonaktif' }}">
                {{ $pengguna->aktif ? 'Aktif' : 'Nonaktif' }}
            </span>
            <div class="profile-actions">
                <a href="{{ route('pengguna.edit', $pengguna) }}" class="btn btn-outline btn-sm">
                    <x-icon name="edit" :size="16" />Ubah data
                </a>
                <a href="{{ route('kehadiran.index', ['pengguna_id' => $pengguna->id]) }}" class="btn btn-primary btn-sm">
                    <x-icon name="history" :size="16" />Buka riwayat
                </a>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2 style="font-size:17px">Informasi kontak &amp; kerja</h2></div>
            <div class="job-list">
                <div><small>Email kantor</small><strong>{{ $pengguna->email }}</strong></div>
                <div><small>Nomor telepon</small><strong>{{ $pengguna->telepon }}</strong></div>
                <div><small>Departemen</small><strong>{{ $pengguna->label_departemen }}</strong></div>
                <div><small>Peran akses</small><strong>{{ $pengguna->jabatan->label }}</strong></div>
                <div><small>Total jadwal tercatat</small><strong>{{ $pengguna->penjadwalan_count }} jadwal</strong></div>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Kehadiran terbaru</h2>
                <p>5 catatan jadwal dan kehadiran terakhir milik {{ $pengguna->nama }}.</p>
            </div>
            <a href="{{ route('kehadiran.index', ['pengguna_id' => $pengguna->id]) }}" class="link-teal">
                Lihat semua <x-icon name="arrow-right" :size="14" :stroke="2.2" />
            </a>
        </div>

        @if ($riwayatTerbaru->isEmpty())
            <div class="empty-state">
                <x-icon name="history" :size="28" />
                <h3>Belum ada catatan jadwal</h3>
                <p>Karyawan ini belum memiliki riwayat kehadiran.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jam masuk</th>
                            <th>Jam pulang</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatTerbaru as $baris)
                            <tr>
                                <td>{{ $baris->tanggal->translatedFormat('d M Y') }}</td>
                                <td>{{ $baris->kehadiran?->waktu_masuk?->format('H:i') ?? '—' }}</td>
                                <td>{{ $baris->kehadiran?->waktu_keluar?->format('H:i') ?? '—' }}</td>
                                <td><span class="badge {{ $baris->kelas_badge }}">{{ $baris->status_tampil }}</span></td>
                                <td>{{ $baris->keterangan }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
