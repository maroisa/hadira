{{-- Kerangka halaman error Hadira (pengganti halaman bawaan Laravel yang berbahasa Inggris) --}}
@extends('layouts.base')
@section('title', $kode.' · Hadira')

@section('body')
<div class="error-page">
    <div class="card error-card">
        <div class="brand error-brand">
            <x-logo />
            <span class="brand-text"><span class="brand-name">Hadira</span><span class="brand-sub">ABSENSI</span></span>
        </div>
        <p class="error-code">{{ $kode }}</p>
        <h1>{{ $judul }}</h1>
        <p class="error-text">{{ $pesan }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
    </div>
</div>
@endsection
