@extends('layouts.app')
@section('title', 'Jadwal · Hadira')
@section('heading', 'Jadwal')
@section('subheading', 'Siapa bekerja kapan. Jadwal yang sudah diabsen terkunci.')

@section('head_action')
    <a href="{{ route('penjadwalan.create') }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Tugaskan jadwal
    </a>
@endsection

@section('content')
@include('partials.tab-admin', ['bagian' => 'jadwal'])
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
        <p class="kosong-teks">Tidak ada jadwal pada rentang tanggal ini.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <colgroup><col style="width:30%"><col style="width:18%"><col style="width:24%"><col style="width:17%"><col style="width:11%"></colgroup>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Tanggal</th>
                        <th>Jam kerja</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penjadwalans as $item)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar">{{ $item->pengguna->inisial }}</span>
                                    <div>
                                        <strong>{{ $item->pengguna->nama }}</strong>
                                        <small>{{ $item->pengguna->label_posisi }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="tgl-riwayat"><strong>{{ $item->tanggal->translatedFormat('d M Y') }}</strong><small>{{ $item->tanggal->translatedFormat('l') }}</small></span></td>
                            <td>
                                <span class="tgl-riwayat">
                                    <strong>{{ $item->jadwal->nama }}</strong>
                                    <small>{{ $item->jadwal->rentang_jam }}{{ str_contains($item->status->nama, 'rumah') ? ', dari rumah' : '' }}</small>
                                </span>
                            </td>
                            <td><span class="badge badge-status {{ $item->kelas_badge }}">{{ ucfirst(mb_strtolower($item->status_tampil)) }}</span></td>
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
                                        <details class="popover-wrap">
                                            <summary class="danger" title="Hapus" aria-label="Hapus jadwal {{ $item->pengguna->nama }} {{ $item->tanggal->translatedFormat('d M') }}">
                                                <x-icon name="trash" :size="18" />
                                            </summary>
                                            <form class="popover-panel" action="{{ route('penjadwalan.destroy', $item) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <h4>Hapus jadwal ini?</h4>
                                                <small class="popover-catatan">{{ $item->pengguna->nama }}, {{ $item->tanggal->translatedFormat('l, j F') }}.</small>
                                                <button type="submit" class="btn btn-danger btn-xs btn-block">Ya, hapus</button>
                                            </form>
                                        </details>
                                    @else
                                        <span class="slot-kosong" aria-hidden="true"></span>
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
