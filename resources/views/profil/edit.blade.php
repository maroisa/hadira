@extends('layouts.app')
@section('title', 'Profil Pengguna · Hadira')
@section('heading', 'Profil Pengguna')
@section('subheading', 'Kelola informasi pribadi dan keamanan akun kamu.')

@section('content')
<div class="profile-grid">
    <div class="stack">
        <section class="card profile-card">
            <span class="avatar lg">{{ $pengguna->inisial }}</span>
            <h2>{{ $pengguna->nama }}</h2>
            <p class="role">{{ $pengguna->label_posisi }}</p>
            <p class="idk">ID Karyawan: {{ $pengguna->kode_karyawan }}</p>
            <span class="badge {{ $pengguna->aktif ? 'badge-hadir' : 'badge-nonaktif' }}">
                {{ $pengguna->aktif ? 'Akun aktif' : 'Nonaktif' }}
            </span>
        </section>

        <section class="card">
            <div class="card-head"><h2 style="font-size:17px">Informasi pekerjaan</h2></div>
            <div class="job-list">
                <div><small>Departemen</small><strong>{{ $pengguna->label_departemen }}</strong></div>
                <div><small>Lokasi kerja</small><strong>{{ $lokasiKantor }}</strong></div>
                <div><small>Tanggal bergabung</small><strong>{{ $pengguna->created_at?->translatedFormat('d F Y') ?? '—' }}</strong></div>
                <div>
                    <small>Jadwal kerja</small>
                    <strong>{{ $jadwalAktif ? $jadwalAktif->nama . ' · ' . $jadwalAktif->rentang_jam : config('absensi.jam_kerja_default') }}</strong>
                </div>
                <div><small>Peran akses</small><strong>{{ ucfirst($pengguna->jabatan->nama) }}</strong></div>
            </div>
        </section>

        <div class="info-bar">
            <span class="left"><x-icon name="info" :size="18" />Perubahan data kepegawaian (email, departemen, jabatan) dikelola oleh administrator HR.</span>
        </div>
    </div>

    <div class="stack">
        <form class="card" action="{{ route('profil.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-head" style="margin-bottom:16px">
                <div>
                    <h2 style="font-size:17px">Informasi pribadi</h2>
                    <p>Pastikan informasi kontak kamu selalu terbaru.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="nama">Nama lengkap</label>
                    <div class="control">
                        <input id="nama" type="text" name="nama" value="{{ old('nama', $pengguna->nama) }}" required>
                    </div>
                </div>
                <div class="field">
                    <label for="kode">ID karyawan</label>
                    <div class="control readonly">
                        <input id="kode" type="text" value="{{ $pengguna->kode_karyawan }}" readonly>
                    </div>
                </div>
                <div class="field">
                    <label for="email">Email kantor</label>
                    <div class="control readonly">
                        <input id="email" type="email" value="{{ $pengguna->email }}" readonly>
                    </div>
                </div>
                <div class="field">
                    <label for="telepon">Nomor telepon</label>
                    <div class="control">
                        <input id="telepon" type="tel" name="telepon" value="{{ old('telepon', $pengguna->telepon) }}" required>
                    </div>
                </div>
                <div class="field">
                    <label for="tanggal_lahir">Tanggal lahir</label>
                    <div class="control">
                        <input id="tanggal_lahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $pengguna->tanggal_lahir?->format('Y-m-d')) }}">
                    </div>
                </div>
                <div class="field">
                    <label for="jenis_kelamin">Jenis kelamin</label>
                    <div class="control">
                        <select id="jenis_kelamin" name="jenis_kelamin">
                            <option value="">— Pilih —</option>
                            <option value="Perempuan" @selected(old('jenis_kelamin', $pengguna->jenis_kelamin) === 'Perempuan')>Perempuan</option>
                            <option value="Laki-laki" @selected(old('jenis_kelamin', $pengguna->jenis_kelamin) === 'Laki-laki')>Laki-laki</option>
                        </select>
                        <x-icon name="chevron-down" :size="16" />
                    </div>
                </div>
                <div class="field full">
                    <label for="alamat">Alamat tempat tinggal</label>
                    <div class="control">
                        <input id="alamat" type="text" name="alamat" value="{{ old('alamat', $pengguna->alamat) }}" placeholder="Contoh: Jl. Melati No. 24, Kartasura">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <small>Email dan ID karyawan dikelola oleh HR.</small>
                <div class="group">
                    <a href="{{ route('profil.edit') }}" class="btn btn-outline btn-sm">Atur ulang</a>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
                </div>
            </div>
        </form>

        <form class="card" action="{{ route('profil.password') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-head" style="margin-bottom:16px">
                <div>
                    <h2 style="font-size:17px">Keamanan akun</h2>
                    <p>Perbarui kata sandi secara berkala untuk menjaga keamanan akun.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field full">
                    <label for="current_password">Kata sandi saat ini</label>
                    <div class="control">
                        <x-icon name="lock" :size="18" />
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                    </div>
                </div>
                <div class="field">
                    <label for="new_password">Kata sandi baru</label>
                    <div class="control">
                        <x-icon name="lock" :size="18" />
                        <input id="new_password" type="password" name="password" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="field">
                    <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                    <div class="control">
                        <x-icon name="lock" :size="18" />
                        <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <small>Minimal 8 karakter.</small>
                <button type="submit" class="btn btn-teal btn-sm">Perbarui kata sandi</button>
            </div>
        </form>
    </div>
</div>
@endsection
