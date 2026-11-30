@php
    $modeEdit = isset($pengguna);
@endphp
<div class="form-grid">
    <div class="field">
        <label for="nama">Nama lengkap</label>
        <div class="control">
            <input id="nama" type="text" name="nama" value="{{ old('nama', $pengguna->nama ?? '') }}" placeholder="Contoh: Ayu Lestari" required>
        </div>
    </div>

    <div class="field">
        <label for="email">Email kantor</label>
        <div class="control">
            <input id="email" type="email" name="email" value="{{ old('email', $pengguna->email ?? '') }}" placeholder="nama@hadira.id" required>
        </div>
    </div>

    <div class="field">
        <label for="telepon">Nomor telepon</label>
        <div class="control">
            <input id="telepon" type="tel" name="telepon" value="{{ old('telepon', $pengguna->telepon ?? '') }}" placeholder="081234567890" required>
        </div>
    </div>

    <div class="field">
        <label for="departemen">Departemen</label>
        <div class="control">
            <input id="departemen" type="text" name="departemen" list="daftar-departemen" value="{{ old('departemen', $pengguna->departemen ?? '') }}" placeholder="Contoh: Produk & Desain">
            <datalist id="daftar-departemen">
                @foreach ($departemens as $dept)
                    <option value="{{ $dept }}"></option>
                @endforeach
            </datalist>
        </div>
    </div>

    <div class="field">
        <label for="posisi">Jabatan fungsional</label>
        <div class="control">
            <input id="posisi" type="text" name="posisi" value="{{ old('posisi', $pengguna->posisi ?? '') }}" placeholder="Contoh: UI/UX Designer">
        </div>
    </div>

    <div class="field">
        <label>Peran sistem</label>
        <div class="control readonly">
            <input type="text" value="Karyawan" readonly aria-describedby="info-peran">
        </div>
        <small id="info-peran" class="muted" style="display:block;margin-top:6px;font-size:12px">Akun admin tidak dapat dibuat dari halaman ini.</small>
    </div>

    <div class="field">
        <label for="password">{{ $modeEdit ? 'Kata sandi baru (opsional)' : 'Kata sandi awal' }}</label>
        <div class="control">
            <input id="password" type="password" name="password" minlength="8" {{ $modeEdit ? '' : 'required' }} placeholder="{{ $modeEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}">
        </div>
    </div>

    <div class="field">
        <label for="password_confirmation">Konfirmasi kata sandi</label>
        <div class="control">
            <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" {{ $modeEdit ? '' : 'required' }}>
        </div>
    </div>

    <div class="field full">
        <label style="display:inline-flex;align-items:center;gap:10px;cursor:pointer">
            <input type="hidden" name="aktif" value="0">
            <input class="check" type="checkbox" name="aktif" value="1" @checked(old('aktif', $pengguna->aktif ?? true))>
            <span>Status akun aktif (dapat masuk dan melakukan absensi)</span>
        </label>
    </div>
</div>
