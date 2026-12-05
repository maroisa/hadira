@php
    $modeEdit = isset($pengguna);
@endphp
{{-- Dikelompokkan per bagian supaya formulir mudah dipindai. Akun yang dibuat di sini selalu berperan karyawan. --}}
<fieldset class="form-bagian">
    <legend>Data diri</legend>
    <div class="form-grid">
        <div class="field">
            <label for="nama">Nama lengkap</label>
            <div class="control">
                <input id="nama" type="text" name="nama" value="{{ old('nama', $pengguna->nama ?? '') }}" autocomplete="off" required>
            </div>
            @error('nama')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="field">
            <label for="telepon">Nomor telepon</label>
            <div class="control">
                <input id="telepon" type="tel" name="telepon" value="{{ old('telepon', $pengguna->telepon ?? '') }}" inputmode="tel" placeholder="Contoh: 0812 3456 7890" required>
            </div>
            @error('telepon')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </div>
</fieldset>

<fieldset class="form-bagian">
    <legend>Pekerjaan</legend>
    <div class="form-grid">
        <div class="field">
            <label for="departemen">Departemen <span class="opsional">opsional</span></label>
            <div class="control">
                <input id="departemen" type="text" name="departemen" list="daftar-departemen" value="{{ old('departemen', $pengguna->departemen ?? '') }}" placeholder="Pilih atau ketik baru">
                <datalist id="daftar-departemen">
                    @foreach ($departemens as $dept)
                        <option value="{{ $dept }}"></option>
                    @endforeach
                </datalist>
            </div>
            @error('departemen')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="field">
            <label for="posisi">Jabatan <span class="opsional">opsional</span></label>
            <div class="control">
                <input id="posisi" type="text" name="posisi" value="{{ old('posisi', $pengguna->posisi ?? '') }}" placeholder="Contoh: UI/UX Designer">
            </div>
            @error('posisi')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </div>
</fieldset>

<fieldset class="form-bagian">
    <legend>Akun</legend>
    <div class="form-grid">
        <div class="field full">
            <label for="email">Email kantor</label>
            <div class="control">
                <input id="email" type="email" name="email" value="{{ old('email', $pengguna->email ?? '') }}" placeholder="nama@hadira.id" autocomplete="off" aria-describedby="info-email" required>
            </div>
            @error('email')<small class="field-error">{{ $message }}</small>@enderror
            <small id="info-email" class="field-bantu">Dipakai karyawan untuk masuk.</small>
        </div>
        <div class="field">
            <label for="password">{{ $modeEdit ? 'Kata sandi baru' : 'Kata sandi awal' }} @if ($modeEdit)<span class="opsional">kosongkan jika tidak diubah</span>@endif</label>
            <div class="control">
                <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" @required(! $modeEdit) placeholder="Minimal 8 karakter">
            </div>
            @error('password')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi</label>
            <div class="control">
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" @required(! $modeEdit)>
            </div>
        </div>
        <label class="field full check-baris">
            <input type="hidden" name="aktif" value="0">
            <input class="check" type="checkbox" name="aktif" value="1" @checked(old('aktif', $pengguna->aktif ?? true))>
            Akun aktif. Kalau dimatikan, karyawan tidak bisa masuk, tetapi riwayatnya tetap tersimpan.
        </label>
    </div>
</fieldset>
