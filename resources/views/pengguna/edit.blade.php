@extends('layouts.app')
@section('title', 'Ubah Karyawan · Hadira')
@section('heading', 'Ubah Data Karyawan')
@section('subheading', 'Perbarui informasi dan status akses ' . $pengguna->nama . '.')

@section('head_action')
    <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">
        <x-icon name="arrow-left" :size="16" />Kembali ke daftar
    </a>
@endsection

@section('content')
<form class="card" action="{{ route('pengguna.update', $pengguna) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="card-head">
        <div>
            <h2>{{ $pengguna->nama }} ({{ $pengguna->kode_karyawan }})</h2>
            <p>Perbarui data kepegawaian, peran, atau atur ulang kata sandi.</p>
        </div>
    </div>

    @include('pengguna._form', ['pengguna' => $pengguna])

    <div class="form-actions">
        <small>Kosongkan kolom kata sandi apabila tidak ingin mengubahnya.</small>
        <div class="group">
            <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
        </div>
    </div>
</form>
@endsection
