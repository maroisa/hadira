@extends('layouts.app')
@section('title', 'Kelola Karyawan · Hadira')
@section('heading', 'Kelola Karyawan')
@section('subheading', 'Tambah, ubah, dan nonaktifkan akun karyawan.')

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

<div class="stats cols-3">
    <article class="card stat">
        <div class="stat-top">Total karyawan <x-icon name="users" :size="20" class="c-blue" /></div>
        <div class="stat-num">{{ $statistik['total'] }}<small>orang</small></div>
        <div class="stat-bar bg-blue"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Karyawan aktif <x-icon name="user-check" :size="20" class="c-green" /></div>
        <div class="stat-num">{{ $statistik['aktif'] }}<small>orang</small></div>
        <div class="stat-bar bg-green"></div>
    </article>
    <article class="card stat">
        <div class="stat-top">Karyawan nonaktif <x-icon name="user-minus" :size="20" class="c-gray" /></div>
        <div class="stat-num">{{ $statistik['nonaktif'] }}<small>orang</small></div>
        <div class="stat-bar bg-gray"></div>
    </article>
</div>

<section class="card" style="margin-top:28px">
    <div class="card-head">
        <div>
            <h2>Daftar karyawan</h2>
            <p>Data akun dan status aktif setiap karyawan.</p>
        </div>
        <div class="emp-actions">
            <a href="{{ route('pengguna.ekspor', request()->query()) }}" class="btn btn-outline btn-sm">
                <x-icon name="download" :size="18" />Ekspor CSV
            </a>
            <a href="{{ route('pengguna.create') }}" class="btn btn-primary btn-sm">
                <x-icon name="plus" :size="18" />Tambah karyawan
            </a>
        </div>
    </div>

    <form class="emp-filter" method="GET" action="{{ route('pengguna.index') }}">
        <div class="control search">
            <x-icon name="search" :size="18" />
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email karyawan...">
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
                <option value="1" @selected(request('aktif') === '1')>Aktif</option>
                <option value="0" @selected(request('aktif') === '0')>Nonaktif</option>
            </select>
            <x-icon name="chevron-down" :size="16" />
        </div>
        <button type="submit" class="btn btn-teal btn-sm">Cari</button>
        @if (request()->hasAny(['q', 'departemen', 'aktif']))
            <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">Atur ulang</a>
        @endif
    </form>

    @if ($penggunas->isEmpty())
        <div class="empty-state">
            <x-icon name="users" :size="28" />
            <h3>Tidak ada karyawan ditemukan</h3>
            <p>Coba ubah kata pencarian atau filter yang dipilih.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="table tall">
                <colgroup><col style="width:31%"><col style="width:18%"><col style="width:19%"><col style="width:18%"><col style="width:14%"></colgroup>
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
                                    <span class="avatar {{ $loop->even ? 'tint' : '' }}">{{ $item->inisial }}</span>
                                    <div>
                                        <strong>{{ $item->nama }}</strong>
                                        <small>{{ $item->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $item->label_departemen }}</td>
                            <td>{{ $item->label_posisi }}</td>
                            <td>
                                <span class="badge {{ $item->aktif ? 'badge-hadir' : 'badge-nonaktif' }}">
                                    {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('pengguna.show', $item) }}" title="Detail {{ $item->nama }}" aria-label="Detail {{ $item->nama }}">
                                        <x-icon name="eye" :size="18" />
                                    </a>
                                    <a href="{{ route('pengguna.edit', $item) }}" title="Ubah {{ $item->nama }}" aria-label="Ubah {{ $item->nama }}">
                                        <x-icon name="edit" :size="18" />
                                    </a>
                                    <a href="{{ route('pengguna.index', array_merge(request()->query(), ['hapus' => $item->id])) }}" class="danger" title="Hapus {{ $item->nama }}" aria-label="Hapus {{ $item->nama }}">
                                        <x-icon name="trash" :size="18" />
                                    </a>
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

<p class="info-plain" style="margin-top:20px">
    <x-icon name="shield" :size="18" />Data karyawan hanya dapat diakses oleh administrator dan manajer yang berwenang.
</p>
@endsection
