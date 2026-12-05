@extends('layouts.app')
@section('title', 'Profil · Hadira')
@section('heading', 'Profil')
@section('subheading', 'Data diri kamu di Hadira.')

@php
    // Tab kata sandi terbuka bila diminta lewat ?ubah_sandi=1 atau bila pengiriman sandi sebelumnya gagal
    $bukaSandi = $modeSandi || $errors->hasAny(['current_password', 'password']);
    // Isian data diri langsung terbuka bila penyimpanan sebelumnya gagal divalidasi
    $bukaUbahDiri = $errors->hasAny(['nama', 'telepon', 'tanggal_lahir', 'jenis_kelamin', 'alamat']);
    $belumDiisi = '<span class="kosong">Belum diisi</span>';
@endphp

@section('content')
<div class="profil">
    {{-- Kartu identitas: data milik HR, hanya dibaca --}}
    <section class="card kartu-pegawai" aria-label="Identitas pegawai">
        <div class="kp-identitas">
            <span class="avatar xl">{{ $pengguna->inisial }}</span>
            <div class="kp-nama">
                <h2>{{ $pengguna->nama }}</h2>
                <p>{{ $pengguna->label_posisi }}, {{ $pengguna->label_departemen }}</p>
            </div>
            <span class="badge {{ $pengguna->aktif ? 'badge-hadir' : 'badge-alpa' }}">{{ $pengguna->aktif ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <dl class="kp-info">
            <div><dt>ID karyawan</dt><dd>{{ $pengguna->kode_karyawan }}</dd></div>
            <div><dt>Email kantor</dt><dd>{{ $pengguna->email }}</dd></div>
            <div><dt>Lokasi kerja</dt><dd>{{ $lokasiKantor }}</dd></div>
            <div><dt>Jadwal kerja</dt><dd>{{ $jadwalAktif ? $jadwalAktif->nama.', '.$jadwalAktif->rentang_jam : config('absensi.jam_kerja_default') }}</dd></div>
            <div><dt>Bergabung</dt><dd>{{ $pengguna->created_at?->translatedFormat('d M Y') ?? '-' }}</dd></div>
            <div><dt>Peran</dt><dd>{{ ucfirst($pengguna->jabatan->nama) }}</dd></div>
        </dl>
    </section>
    <p class="kp-catatan">Data di atas dikelola HR. Kalau ada yang keliru, kabari <a href="mailto:hr@hadira.id">hr@hadira.id</a>.</p>

    {{-- Dua tab tanpa JavaScript: radio + label. Hanya satu bagian yang tampil sekaligus. --}}
    <div class="profil-tab">
        <input type="radio" name="tab-profil" id="tab-diri" class="sr-only" @checked(! $bukaSandi)>
        <input type="radio" name="tab-profil" id="tab-sandi" class="sr-only" @checked($bukaSandi)>
        <div class="tab-daftar">
            <label for="tab-diri">Data diri</label>
            <label for="tab-sandi">Kata sandi</label>
        </div>

        {{-- Tab data diri: tampil sebagai teks, isian baru muncul setelah "Ubah" --}}
        <section class="card tab-isi isi-diri" aria-labelledby="judul-diri">
            <input type="checkbox" id="ubah-diri" class="sr-only" @checked($bukaUbahDiri) aria-label="Ubah data diri">

            <div class="lihat-diri">
                <div class="tab-kepala">
                    <div>
                        <h2 id="judul-diri" class="sr-only">Data diri</h2>
                        <p>Dipakai HR untuk menghubungi kamu.</p>
                    </div>
                    <label for="ubah-diri" class="btn btn-outline btn-sm"><x-icon name="edit" :size="16" />Ubah</label>
                </div>
                <dl class="profil-data">
                    <div><dt>Nama lengkap</dt><dd>{{ $pengguna->nama }}</dd></div>
                    <div><dt>Nomor telepon</dt><dd>{!! e($pengguna->telepon) ?: $belumDiisi !!}</dd></div>
                    <div><dt>Tanggal lahir</dt><dd>{!! $pengguna->tanggal_lahir ? e($pengguna->tanggal_lahir->translatedFormat('d F Y')) : $belumDiisi !!}</dd></div>
                    <div><dt>Jenis kelamin</dt><dd>{!! e($pengguna->jenis_kelamin) ?: $belumDiisi !!}</dd></div>
                    <div class="lebar"><dt>Alamat</dt><dd>{!! e($pengguna->alamat) ?: $belumDiisi !!}</dd></div>
                </dl>
            </div>

            <form class="ubah-diri" action="{{ route('profil.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="tab-kepala">
                    <div>
                        <h2>Ubah data diri</h2>
                        <p>Simpan untuk memperbarui, atau batalkan kalau tidak jadi.</p>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="nama">Nama lengkap</label>
                        <div class="control">
                            <input id="nama" type="text" name="nama" value="{{ old('nama', $pengguna->nama) }}" autocomplete="name" required>
                        </div>
                        @error('nama')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="field">
                        <label for="telepon">Nomor telepon</label>
                        <div class="control">
                            <input id="telepon" type="tel" name="telepon" value="{{ old('telepon', $pengguna->telepon) }}" autocomplete="tel" inputmode="tel" required>
                        </div>
                        @error('telepon')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="field">
                        <label for="tanggal_lahir">Tanggal lahir <span class="opsional">opsional</span></label>
                        <div class="control">
                            <input id="tanggal_lahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $pengguna->tanggal_lahir?->format('Y-m-d')) }}" autocomplete="bday">
                        </div>
                    </div>
                    <div class="field">
                        <label for="jenis_kelamin">Jenis kelamin <span class="opsional">opsional</span></label>
                        <div class="control select">
                            <select id="jenis_kelamin" name="jenis_kelamin">
                                <option value="">Tidak disebutkan</option>
                                <option value="Perempuan" @selected(old('jenis_kelamin', $pengguna->jenis_kelamin) === 'Perempuan')>Perempuan</option>
                                <option value="Laki-laki" @selected(old('jenis_kelamin', $pengguna->jenis_kelamin) === 'Laki-laki')>Laki-laki</option>
                            </select>
                            <x-icon name="chevron-down" :size="16" />
                        </div>
                    </div>
                    <div class="field full">
                        <label for="alamat">Alamat tempat tinggal <span class="opsional">opsional</span></label>
                        <div class="control">
                            <input id="alamat" type="text" name="alamat" value="{{ old('alamat', $pengguna->alamat) }}" autocomplete="street-address" placeholder="Contoh: Jl. Melati No. 24, Kartasura">
                        </div>
                    </div>
                </div>
                <div class="profil-aksi">
                    <label for="ubah-diri" class="btn btn-outline btn-sm">Batal</label>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
                </div>
            </form>
        </section>

        {{-- Tab kata sandi --}}
        <section class="card tab-isi isi-sandi" aria-labelledby="judul-sandi">
            <div class="tab-kepala">
                <div>
                    <h2 id="judul-sandi" class="sr-only">Kata sandi</h2>
                    <p>Ganti kata sandi kalau kamu merasa akunmu tidak aman.</p>
                </div>
            </div>
            <form action="{{ route('profil.password') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="field full">
                        <label for="current_password">Kata sandi saat ini</label>
                        <div class="control">
                            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                        </div>
                        @error('current_password')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="field">
                        <label for="new_password">Kata sandi baru</label>
                        <div class="control">
                            <input id="new_password" type="password" name="password" minlength="8" autocomplete="new-password" aria-describedby="syarat-sandi" required>
                        </div>
                        @error('password')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Ulangi kata sandi baru</label>
                        <div class="control">
                            <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                </div>
                <div class="profil-aksi">
                    <small id="syarat-sandi">Minimal 8 karakter.</small>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan kata sandi</button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
