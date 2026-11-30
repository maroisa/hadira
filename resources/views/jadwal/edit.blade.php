@extends('layouts.app')
@section('title', 'Ubah Jadwal Kerja · Hadira')
@section('heading', 'Ubah Jadwal Kerja')
@section('subheading', 'Perbarui jam kerja untuk ' . $jadwal->nama . '.')

@section('head_action')
    <a href="{{ route('jadwal.index') }}" class="btn btn-outline btn-sm">
        <x-icon name="arrow-left" :size="16" />Kembali
    </a>
@endsection

@section('content')
<form class="card" action="{{ route('jadwal.update', $jadwal) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="form-grid">
        <div class="field full">
            <label for="nama">Nama jadwal</label>
            <div class="control">
                <input id="nama" type="text" name="nama" value="{{ old('nama', $jadwal->nama) }}" required>
            </div>
        </div>
        <div class="field">
            <label for="jam_masuk">Jam masuk</label>
            <div class="control">
                <input id="jam_masuk" type="time" name="jam_masuk" value="{{ old('jam_masuk', substr($jadwal->jam_masuk, 0, 5)) }}" required>
            </div>
        </div>
        <div class="field">
            <label for="jam_pulang">Jam pulang</label>
            <div class="control">
                <input id="jam_pulang" type="time" name="jam_pulang" value="{{ old('jam_pulang', substr($jadwal->jam_pulang, 0, 5)) }}" required>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <small>Perubahan jam akan memengaruhi perhitungan keterlambatan pada jadwal ini.</small>
        <div class="group">
            <a href="{{ route('jadwal.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
        </div>
    </div>
</form>
@endsection
