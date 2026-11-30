@extends('layouts.app')
@section('title', 'Tambah Jadwal Kerja · Hadira')
@section('heading', 'Tambah Jadwal Kerja')
@section('subheading', 'Buat pola jam masuk dan jam pulang baru.')

@section('head_action')
    <a href="{{ route('jadwal.index') }}" class="btn btn-outline btn-sm">
        <x-icon name="arrow-left" :size="16" />Kembali
    </a>
@endsection

@section('content')
<form class="card" action="{{ route('jadwal.store') }}" method="POST">
    @csrf
    <div class="form-grid">
        <div class="field full">
            <label for="nama">Nama jadwal</label>
            <div class="control">
                <input id="nama" type="text" name="nama" value="{{ old('nama') }}" placeholder="Contoh: Jam Pagi" required>
            </div>
        </div>
        <div class="field">
            <label for="jam_masuk">Jam masuk</label>
            <div class="control">
                <input id="jam_masuk" type="time" name="jam_masuk" value="{{ old('jam_masuk', '08:00') }}" required>
            </div>
        </div>
        <div class="field">
            <label for="jam_pulang">Jam pulang</label>
            <div class="control">
                <input id="jam_pulang" type="time" name="jam_pulang" value="{{ old('jam_pulang', '17:00') }}" required>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <small>Jam pulang harus lebih akhir dari jam masuk.</small>
        <div class="group">
            <a href="{{ route('jadwal.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan jadwal</button>
        </div>
    </div>
</form>
@endsection
