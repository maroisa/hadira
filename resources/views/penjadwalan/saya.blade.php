@extends('layouts.app')
@section('title', 'Jadwal Saya · Hadira')
@section('heading', 'Jadwal Saya')
@section('subheading', 'Daftar jadwal kerja kamu mulai hari ini dan hari-hari mendatang.')

@section('head_action')
    <a href="{{ route('kehadiran.index', ['aksi' => 'izin']) }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Ajukan izin / sakit
    </a>
@endsection

@section('content')
<section class="card">
    <div class="card-head">
        <div>
            <h2>Jadwal kerja mendatang</h2>
            <p>Pastikan hadir tepat waktu sesuai jadwal yang ditugaskan.</p>
        </div>
    </div>

    @if ($jadwalSaya->isEmpty())
        <div class="empty-state">
            <x-icon name="calendar" :size="28" />
            <h3>Belum ada jadwal mendatang</h3>
            <p>Jadwal kerja baru akan muncul setelah ditugaskan oleh admin.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jam kerja</th>
                        <th>Jam kerja</th>
                        <th>Tempat / Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jadwalSaya as $baris)
                        <tr>
                            <td><strong>{{ $baris->tanggal->translatedFormat('l, d F Y') }}</strong></td>
                            <td>{{ $baris->jadwal->nama }}</td>
                            <td>{{ $baris->jadwal->rentang_jam }} WIB</td>
                            <td><span class="badge {{ $baris->kelas_badge }}">{{ $baris->status->nama }}</span></td>
                            <td>{{ $baris->keterangan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $jadwalSaya->links() }}
    @endif
</section>
@endsection
