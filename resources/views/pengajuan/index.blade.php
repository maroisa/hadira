@extends('layouts.app')
@section('title', 'Pengajuan Izin · Hadira')
@section('heading', 'Pengajuan Izin, Sakit & Cuti')
@section('subheading', 'Setujui atau tolak pengajuan karyawan. Hanya pengajuan yang disetujui yang tercatat di riwayat.')

@php
    $tabs = [
        \App\Models\PengajuanIzin::MENUNGGU => 'Menunggu',
        \App\Models\PengajuanIzin::DISETUJUI => 'Disetujui',
        \App\Models\PengajuanIzin::DITOLAK => 'Ditolak',
    ];
@endphp

@section('content')
<section class="card">
    <nav class="seg-tabs" aria-label="Filter status pengajuan">
        @foreach ($tabs as $kunci => $label)
            <a href="{{ route('pengajuan.index', ['status' => $kunci]) }}" class="{{ $status === $kunci ? 'active' : '' }}" @if($status === $kunci) aria-current="page" @endif>
                {{ $label }} <span class="seg-count">{{ $jumlah[$kunci] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    @if ($pengajuans->isEmpty())
        <div class="empty-state">
            <x-icon name="file-check" :size="28" />
            <h3>Tidak ada pengajuan {{ mb_strtolower($tabs[$status]) }}</h3>
            <p>Pengajuan baru dari karyawan akan muncul di sini.</p>
        </div>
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
                                    <span class="avatar tint">{{ $pengajuan->pengguna->inisial }}</span>
                                    <div>
                                        <strong>{{ $pengajuan->pengguna->nama }}</strong>
                                        <small>Diajukan {{ $pengajuan->created_at?->translatedFormat('d M, H:i') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-{{ mb_strtolower($pengajuan->jenis) }}">{{ $pengajuan->jenis }}</span></td>
                            <td>{{ $pengajuan->label_tanggal }}<small class="cell-sub">{{ $pengajuan->jumlah_hari }} hari</small></td>
                            <td class="cell-wrap">{{ $pengajuan->alasan }}</td>
                            <td>
                                @if ($pengajuan->masihMenunggu())
                                    <div class="approve-actions">
                                        <form action="{{ route('pengajuan.setujui', $pengajuan) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-teal btn-xs"><x-icon name="check" :size="15" :stroke="2.4" />Setujui</button>
                                        </form>
                                        <details class="popover-wrap">
                                            <summary class="btn btn-outline btn-xs">Tolak</summary>
                                            <form class="popover-panel" action="{{ route('pengajuan.tolak', $pengajuan) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <h4>Tolak pengajuan?</h4>
                                                <div class="control sm" style="margin:8px 0 10px">
                                                    <input type="text" name="catatan_admin" maxlength="150" placeholder="Alasan penolakan (opsional)" aria-label="Alasan penolakan">
                                                </div>
                                                <button type="submit" class="btn btn-danger btn-xs btn-block">Ya, tolak</button>
                                            </form>
                                        </details>
                                    </div>
                                @else
                                    <span class="badge {{ $pengajuan->kelas_badge }}">{{ $pengajuan->label_status }}</span>
                                    <small class="cell-sub">
                                        {{ $pengajuan->pemroses?->nama ?? 'Admin' }} · {{ $pengajuan->diproses_pada?->translatedFormat('d M Y') }}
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

<div class="info-bar" style="margin-top:24px">
    <span class="left"><x-icon name="info" :size="18" />Menyetujui pengajuan akan mengubah status jadwal pada tanggal tersebut. Hari yang sudah diabsen tidak ikut berubah.</span>
</div>
@endsection
