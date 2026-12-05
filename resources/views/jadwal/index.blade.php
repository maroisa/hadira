@extends('layouts.app')
@section('title', 'Jam Kerja · Hadira')
@section('heading', 'Jadwal')
@section('subheading', 'Jam kerja dipakai saat menugaskan jadwal dan untuk menentukan keterlambatan.')

@section('head_action')
    <a href="{{ route('jadwal.create') }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Tambah jam kerja
    </a>
@endsection

@section('content')
@include('partials.tab-admin', ['bagian' => 'jadwal'])
<section class="card">
    @if ($jadwals->isEmpty())
        <p class="kosong-teks">Belum ada jam kerja. Tambahkan satu sebelum menugaskan jadwal ke karyawan.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <colgroup><col style="width:32%"><col style="width:20%"><col style="width:20%"><col style="width:16%"><col style="width:12%"></colgroup>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Jam masuk</th>
                        <th>Jam pulang</th>
                        <th>Dipakai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jadwals as $jadwal)
                        <tr>
                            <td><strong>{{ $jadwal->nama }}</strong></td>
                            <td>{{ substr($jadwal->jam_masuk, 0, 5) }} WIB</td>
                            <td>{{ substr($jadwal->jam_pulang, 0, 5) }} WIB</td>
                            <td>{{ $jadwal->penjadwalan_count > 0 ? $jadwal->penjadwalan_count.' hari kerja' : 'Belum dipakai' }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('jadwal.edit', $jadwal) }}" title="Ubah {{ $jadwal->nama }}" aria-label="Ubah {{ $jadwal->nama }}">
                                        <x-icon name="edit" :size="18" />
                                    </a>
                                    {{-- Jam kerja yang sudah dipakai tidak bisa dihapus, jadi tombolnya tidak ditampilkan --}}
                                    @if ($jadwal->penjadwalan_count === 0)
                                        <details class="popover-wrap">
                                            <summary class="danger" title="Hapus {{ $jadwal->nama }}" aria-label="Hapus {{ $jadwal->nama }}">
                                                <x-icon name="trash" :size="18" />
                                            </summary>
                                            <form class="popover-panel" action="{{ route('jadwal.destroy', $jadwal) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <h4>Hapus {{ $jadwal->nama }}?</h4>
                                                <small class="popover-catatan">Belum ada karyawan yang memakai jam kerja ini.</small>
                                                <button type="submit" class="btn btn-danger btn-xs btn-block">Ya, hapus</button>
                                            </form>
                                        </details>
                                    @endif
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
