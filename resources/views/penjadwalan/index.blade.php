@extends('layouts.app')
@section('title', 'Penjadwalan Karyawan · Hadira')
@section('heading', 'Penjadwalan Karyawan')
@section('subheading', 'Atur penugasan jam kerja anggota tim. Jadwal yang sudah diabsen otomatis terkunci.')

@section('head_action')
    <a href="{{ route('penjadwalan.create') }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Tugaskan jadwal
    </a>
@endsection

@section('content')
<section class="card">
    <form class="filter-row filter-fit" method="GET" action="{{ route('penjadwalan.index') }}">
        <div class="control sm date-range">
            <input type="date" name="dari" value="{{ $dari }}" aria-label="Dari tanggal">
            <span class="muted" aria-hidden="true">–</span>
            <input type="date" name="sampai" value="{{ $sampai }}" aria-label="Sampai tanggal">
        </div>
        <div class="control select sm">
            <select name="pengguna_id" aria-label="Karyawan">
                <option value="">Semua karyawan</option>
                @foreach ($penggunas as $p)
                    <option value="{{ $p->id }}" @selected((int) request('pengguna_id') === $p->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <div class="control select sm">
            <select name="jadwal_id" aria-label="Jadwal">
                <option value="">Semua jam kerja</option>
                @foreach ($jadwals as $j)
                    <option value="{{ $j->id }}" @selected((int) request('jadwal_id') === $j->id)>{{ $j->nama }}</option>
                @endforeach
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <div class="control select sm">
            <select name="status_id" aria-label="Status">
                <option value="">Semua status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->id }}" @selected((int) request('status_id') === $s->id)>{{ $s->nama }}</option>
                @endforeach
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <button type="submit" class="btn btn-teal btn-sm">Terapkan</button>
        @if (request()->hasAny(['dari', 'sampai', 'pengguna_id', 'jadwal_id', 'status_id']))
            <a href="{{ route('penjadwalan.index') }}" class="btn btn-outline btn-sm">Atur ulang</a>
        @endif
    </form>

    @if ($penjadwalans->isEmpty())
        <div class="empty-state">
            <x-icon name="calendar" :size="28" />
            <h3>Tidak ada penjadwalan pada rentang ini</h3>
            <p>Gunakan tombol Tugaskan jadwal untuk menambahkan jadwal karyawan.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <colgroup><col style="width:25%"><col style="width:18%"><col style="width:20%"><col style="width:16%"><col style="width:11%"><col style="width:10%"></colgroup>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Tanggal</th>
                        <th>Jadwal</th>
                        <th>Status jadwal</th>
                        <th>Kehadiran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penjadwalans as $item)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar {{ $loop->even ? 'tint' : '' }}">{{ $item->pengguna->inisial }}</span>
                                    <div>
                                        <strong>{{ $item->pengguna->nama }}</strong>
                                        <small>{{ $item->pengguna->label_posisi }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $item->tanggal->translatedFormat('d M Y') }}</td>
                            <td>{{ $item->jadwal->nama }} ({{ $item->jadwal->rentang_jam }})</td>
                            <td>{{ $item->status->nama }}</td>
                            <td><span class="badge {{ $item->kelas_badge }}">{{ $item->status_tampil }}</span></td>
                            <td>
                                {{-- Dua slot tetap supaya ikon tidak bergeser antar baris --}}
                                <div class="row-actions">
                                    @if ($item->terkunci)
                                        <span class="is-locked" title="Terkunci: karyawan sudah absen" aria-label="Terkunci, karyawan sudah absen">
                                            <x-icon name="lock" :size="17" />
                                        </span>
                                    @else
                                        <a href="{{ route('penjadwalan.edit', $item) }}" title="{{ $item->sudah_lewat ? 'Catat izin/sakit/cuti' : 'Ubah' }}" aria-label="Ubah penjadwalan">
                                            <x-icon name="edit" :size="18" />
                                        </a>
                                    @endif
                                    @if ($item->bisa_dihapus)
                                        <form action="{{ route('penjadwalan.destroy', $item) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="danger" title="Hapus" aria-label="Hapus penjadwalan">
                                                <x-icon name="trash" :size="18" />
                                            </button>
                                        </form>
                                    @else
                                        <span class="is-disabled" title="Tidak dapat dihapus" aria-hidden="true">
                                            <x-icon name="trash" :size="18" />
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $penjadwalans->links() }}
    @endif
</section>
@endsection
