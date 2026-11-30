@extends('layouts.app')
@section('title', 'Jadwal Kerja · Hadira')
@section('heading', 'Jadwal Kerja')
@section('subheading', 'Kelola daftar jam kerja operasional perusahaan.')

@section('head_action')
    <a href="{{ route('jadwal.create') }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Tambah jadwal
    </a>
@endsection

@section('content')
<section class="card">
    <div class="card-head">
        <div>
            <h2>Daftar jam kerja</h2>
            <p>Jadwal ini digunakan sebagai acuan penentuan keterlambatan absensi.</p>
        </div>
    </div>

    @if ($jadwals->isEmpty())
        <div class="empty-state">
            <x-icon name="clock" :size="28" />
            <h3>Belum ada jadwal kerja</h3>
            <p>Tambahkan jadwal kerja pertama untuk mulai menugaskan karyawan.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <colgroup><col style="width:32%"><col style="width:20%"><col style="width:20%"><col style="width:16%"><col style="width:12%"></colgroup>
                <thead>
                    <tr>
                        <th>Nama jadwal</th>
                        <th>Jam masuk</th>
                        <th>Jam pulang</th>
                        <th>Digunakan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jadwals as $jadwal)
                        <tr>
                            <td><strong>{{ $jadwal->nama }}</strong></td>
                            <td>{{ substr($jadwal->jam_masuk, 0, 5) }} WIB</td>
                            <td>{{ substr($jadwal->jam_pulang, 0, 5) }} WIB</td>
                            <td>{{ $jadwal->penjadwalan_count }} penjadwalan</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('jadwal.edit', $jadwal) }}" title="Ubah {{ $jadwal->nama }}" aria-label="Ubah {{ $jadwal->nama }}">
                                        <x-icon name="edit" :size="18" />
                                    </a>
                                    <form action="{{ route('jadwal.destroy', $jadwal) }}" method="POST" style="display:inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger" title="Hapus {{ $jadwal->nama }}" aria-label="Hapus {{ $jadwal->nama }}">
                                            <x-icon name="trash" :size="18" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $jadwals->links() }}
    @endif
</section>
@endsection
