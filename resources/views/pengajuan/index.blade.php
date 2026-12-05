@extends('layouts.app')
@section('title', 'Pengajuan Izin · Hadira')
@section('heading', 'Kehadiran')
@section('subheading', 'Pengajuan izin, sakit, dan cuti. Yang disetujui langsung mengubah jadwal karyawan, kecuali hari yang sudah diabsen.')

@php
    $tabs = [
        \App\Models\PengajuanIzin::MENUNGGU => 'Menunggu',
        \App\Models\PengajuanIzin::DISETUJUI => 'Disetujui',
        \App\Models\PengajuanIzin::DITOLAK => 'Ditolak',
    ];
@endphp

@section('content')
@include('partials.tab-admin', ['bagian' => 'kehadiran'])
<section class="card">
    <nav class="seg-tabs" aria-label="Filter status pengajuan">
        @foreach ($tabs as $kunci => $label)
            <a href="{{ route('pengajuan.index', ['status' => $kunci]) }}" class="{{ $status === $kunci ? 'active' : '' }}" @if($status === $kunci) aria-current="page" @endif>
                {{ $label }} <span class="seg-count">{{ $jumlah[$kunci] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    @if ($pengajuans->isEmpty())
        <p class="kosong-teks">Tidak ada pengajuan {{ mb_strtolower($tabs[$status]) }}. @if ($status === \App\Models\PengajuanIzin::MENUNGGU) Pengajuan baru dari karyawan akan muncul di sini.@endif</p>
    @else
        <div class="table-wrap">
            <table class="table tall">
                <colgroup>
                    <col style="width:24%"><col style="width:11%"><col style="width:16%"><col style="width:25%"><col style="width:24%">
                </colgroup>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Alasan</th>
                        <th>{{ $status === \App\Models\PengajuanIzin::MENUNGGU ? 'Aksi' : 'Diproses' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pengajuans as $pengajuan)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar">{{ $pengajuan->pengguna->inisial }}</span>
                                    <div>
                                        <strong>{{ $pengajuan->pengguna->nama }}</strong>
                                        <small>Diajukan {{ $pengajuan->created_at?->translatedFormat('d M, H:i') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-status badge-{{ mb_strtolower($pengajuan->jenis) }}">{{ $pengajuan->jenis }}</span></td>
                            <td>{{ $pengajuan->label_tanggal }}<small class="cell-sub">{{ $pengajuan->jumlah_hari }} hari</small></td>
                            <td class="cell-wrap">{{ $pengajuan->alasan }}</td>
                            <td>
                                @if ($pengajuan->masihMenunggu())
                                    @include('pengajuan._aksi', ['pengajuan' => $pengajuan])
                                @else
                                    <span class="badge {{ $pengajuan->kelas_badge }}">{{ $pengajuan->label_status }}</span>
                                    <small class="cell-sub">
                                        {{ $pengajuan->pemroses?->nama ?? 'Admin' }}, {{ $pengajuan->diproses_pada?->translatedFormat('d M Y') }}
                                    </small>
                                    @if ($pengajuan->catatan_admin)
                                        <small class="cell-sub">“{{ $pengajuan->catatan_admin }}”</small>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $pengajuans->links() }}
    @endif
</section>

@endsection
