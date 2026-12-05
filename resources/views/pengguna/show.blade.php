@extends('layouts.app')
@section('title', $pengguna->nama.' · Hadira')
@section('heading', 'Detail karyawan')
@section('subheading', 'Data akun dan kehadiran terakhir.')

@section('head_action')
    <a href="{{ route('pengguna.edit', $pengguna) }}" class="btn btn-outline btn-sm">
        <x-icon name="edit" :size="16" />Ubah data
    </a>
@endsection

@section('content')
{{-- Bentuk kartu sama dengan halaman Profil milik karyawan, supaya admin melihat data yang sama --}}
<section class="card kartu-pegawai">
    <div class="kp-identitas">
        <span class="avatar xl">{{ $pengguna->inisial }}</span>
        <div class="kp-nama">
            <h2>{{ $pengguna->nama }}</h2>
            <p>{{ $pengguna->label_posisi }}, {{ $pengguna->label_departemen }}, {{ $pengguna->kode_karyawan }}</p>
        </div>
        <span class="badge {{ $pengguna->aktif ? 'badge-hadir' : 'badge-nonaktif' }}">{{ $pengguna->aktif ? 'Aktif' : 'Nonaktif' }}</span>
    </div>
    <dl class="kp-info kp-empat">
        <div><dt>Email kantor</dt><dd>{{ $pengguna->email }}</dd></div>
        <div><dt>Nomor telepon</dt><dd>{{ $pengguna->telepon ?: '-' }}</dd></div>
        <div><dt>Bergabung</dt><dd>{{ $pengguna->created_at?->translatedFormat('d M Y') ?? '-' }}</dd></div>
        <div><dt>Hari kerja tercatat</dt><dd>{{ $pengguna->penjadwalan_count }}</dd></div>
    </dl>
</section>

<section class="card" style="margin-top:20px">
    <div class="card-head">
        <div>
            <h2>Kehadiran terakhir</h2>
            <p>Lima hari kerja terakhir sampai hari ini.</p>
        </div>
        <a href="{{ route('kehadiran.index', ['pengguna_id' => $pengguna->id]) }}" class="tautan-teks">Semua di rekap</a>
    </div>

    @if ($riwayatTerbaru->isEmpty())
        <p class="kosong-teks">Belum ada catatan kehadiran.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <colgroup><col style="width:20%"><col style="width:11%"><col style="width:11%"><col style="width:18%"><col style="width:18%"><col></colgroup>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                        <th>Lokasi</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayatTerbaru as $baris)
                        <tr>
                            <td><span class="tgl-riwayat"><strong>{{ $baris->tanggal->translatedFormat('d M Y') }}</strong><small>{{ $baris->tanggal->translatedFormat('l') }}</small></span></td>
                            <td class="jam">{!! $baris->kehadiran?->waktu_masuk?->format('H:i') ?? '<span class="kosong">—</span>' !!}</td>
                            <td class="jam">{!! $baris->kehadiran?->waktu_keluar?->format('H:i') ?? '<span class="kosong">—</span>' !!}</td>
                            <td><span class="badge badge-status {{ $baris->kelas_badge }}">{{ ucfirst(mb_strtolower($baris->status_tampil)) }}</span></td>
                            <td>
                                @if ($baris->kehadiran?->status_lokasi_masuk)
                                    <x-lokasi-absen :kehadiran="$baris->kehadiran" ringkas />
                                @else
                                    <span class="kosong">—</span>
                                @endif
                            </td>
                            <td class="cell-wrap">{!! $baris->catatan_tambahan ? e($baris->catatan_tambahan) : '<span class="kosong">—</span>' !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
