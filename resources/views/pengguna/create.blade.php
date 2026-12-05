@extends('layouts.app')
@section('title', 'Tambah Karyawan · Hadira')
@section('heading', 'Tambah Karyawan')
@section('subheading', 'Buat akun supaya karyawan bisa masuk dan absen.')

@section('content')
<form class="card form-sempit" action="{{ route('pengguna.store') }}" method="POST">
    @csrf
    @include('pengguna._form')

    <div class="form-actions">
        <small></small>
        <div class="group">
            <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan karyawan</button>
        </div>
    </div>
</form>
@endsection
