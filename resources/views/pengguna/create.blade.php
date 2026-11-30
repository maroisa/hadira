@extends('layouts.app')
@section('title', 'Tambah Karyawan · Hadira')
@section('heading', 'Tambah Karyawan')
@section('subheading', 'Daftarkan anggota tim baru ke sistem Hadira.')

@section('head_action')
    <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">
        <x-icon name="arrow-left" :size="16" />Kembali ke daftar
    </a>
@endsection

@section('content')
<form class="card" action="{{ route('pengguna.store') }}" method="POST">
    @csrf
    <div class="card-head">
        <div>
            <h2>Formulir karyawan baru</h2>
            <p>Lengkapi identitas dan hak akses akun karyawan.</p>
        </div>
    </div>

    @include('pengguna._form')

    <div class="form-actions">
        <small>Email akan digunakan oleh karyawan untuk masuk ke sistem.</small>
        <div class="group">
            <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan karyawan</button>
        </div>
    </div>
</form>
@endsection
