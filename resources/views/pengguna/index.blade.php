@extends('layouts.app')
@section('title', 'Karyawan · Hadira')
@section('heading', 'Karyawan')
@section('subheading', $statistik['aktif'].' karyawan aktif'.($statistik['nonaktif'] > 0 ? ', '.$statistik['nonaktif'].' nonaktif' : '').'.')

@section('head_action')
    <a href="{{ route('pengguna.create') }}" class="btn btn-primary btn-sm">
        <x-icon name="plus" :size="18" />Tambah karyawan
    </a>
@endsection

@section('content')
@if ($konfirmasiHapus)
    <section class="card" style="margin-bottom:24px;border:1px solid #F5CACA;background:#FFFBFB">
        <div class="card-head">
            <div>
                <h2 style="color:#A62B2B">Konfirmasi hapus karyawan</h2>
                <p>Apakah Anda yakin ingin menghapus <strong>{{ $konfirmasiHapus->nama }}</strong> ({{ $konfirmasiHapus->email }})? Tindakan ini tidak dapat dibatalkan.</p>
            </div>
        </div>
        <div style="display:flex;gap:12px;justify-content:flex-end">
            <a href="{{ route('pengguna.index', request()->except('hapus')) }}" class="btn btn-outline btn-sm">Batal</a>
            <form action="{{ route('pengguna.destroy', $konfirmasiHapus) }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">
                    <x-icon name="trash" :size="16" />Ya, hapus permanen
                </button>
            </form>
        </div>
    </section>
@endif

<section class="card">
    <form class="emp-filter" method="GET" action="{{ route('pengguna.index') }}">
        <div class="control search">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email" aria-label="Cari karyawan">
        </div>
        <div class="control select">
            <select name="departemen" aria-label="Departemen">
                <option value="">Semua departemen</option>
                @foreach ($departemens as $dept)
                    <option value="{{ $dept }}" @selected(request('departemen') === $dept)>{{ $dept }}</option>
                @endforeach
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <div class="control select sm">
            <select name="aktif" aria-label="Status">
                <option value="">Semua status</option>
                <option value="1" @selected(request('aktif') === '1')>Aktif ({{ $statistik['aktif'] }})</option>
                <option value="0" @selected(request('aktif') === '0')>Nonaktif ({{ $statistik['nonaktif'] }})</option>
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <button type="submit" class="btn btn-teal btn-sm">Cari</button>
        @if (request()->hasAny(['q', 'departemen', 'aktif']))
            <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">Atur ulang</a>
        @endif
        <a href="{{ route('pengguna.ekspor', request()->query()) }}" class="btn btn-outline btn-sm emp-ekspor">
            <x-icon name="download" :size="18" />Ekspor CSV
        </a>
    </form>

    @if ($penggunas->isEmpty())
        <p class="kosong-teks">Tidak ada karyawan yang cocok dengan pencarian ini.</p>
    @else
        <div class="table-wrap">
            <table class="table tall">
                <colgroup><col style="width:34%"><col style="width:20%"><col style="width:20%"><col style="width:16%"><col style="width:10%"></colgroup>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Departemen</th>
                        <th>Jabatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penggunas as $item)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar">{{ $item->inisial }}</span>
                                    <div>
                                        <strong><a href="{{ route('pengguna.show', $item) }}" class="tautan-baris">{{ $item->nama }}</a></strong>
                                        <small>{{ $item->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $item->label_departemen }}</td>
                            <td>{{ $item->label_posisi }}</td>
                            <td>
                                <span class="badge badge-status {{ $item->aktif ? 'badge-hadir' : 'badge-nonaktif' }}">
                                    {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('pengguna.edit', $item) }}" title="Ubah {{ $item->nama }}" aria-label="Ubah {{ $item->nama }}">
                                        <x-icon name="edit" :size="18" />
                                    </a>
                                    {{-- Hapus hanya untuk akun yang belum punya riwayat; selain itu cukup dinonaktifkan lewat Ubah --}}
                                    @if ($item->penjadwalan_count === 0 && $item->pengajuan_izin_count === 0)
                                        <a href="{{ route('pengguna.index', array_merge(request()->query(), ['hapus' => $item->id])) }}" class="danger" title="Hapus {{ $item->nama }}" aria-label="Hapus {{ $item->nama }}">
                                            <x-icon name="trash" :size="18" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $penggunas->links() }}
    @endif
</section>

@endsection
