@extends('layouts.app')
@section('title', 'Ubah Karyawan · Hadira')
@section('heading', 'Ubah Karyawan')
@section('subheading', $pengguna->nama.', '.$pengguna->kode_karyawan)

@section('content')
<form class="card form-sempit" action="{{ route('pengguna.update', $pengguna) }}" method="POST">
    @csrf
    @method('PUT')
    @include('pengguna._form', ['pengguna' => $pengguna])

    <div class="form-actions">
        <small></small>
        <div class="group">
            <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
        </div>
    </div>
</form>
@endsection
