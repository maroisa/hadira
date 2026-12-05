@extends('layouts.base')
@section('title', 'Masuk · Hadira')

@php
    // Akun demo selalu ditampilkan & diisikan otomatis supaya tim mudah mencoba aplikasi.
    // Hapus bagian ini sebelum aplikasi dipakai sungguhan.
    $modeDemo = true;
    $emailDemo = 'ayu.lestari@hadira.id';
    $sandiDemo = 'password123';
@endphp

@section('body')
<div class="halaman-masuk" id="halaman-masuk">
    @include('auth._kebun-teh')

    <header class="atas">
        <div class="merek pil">
            <svg width="34" height="34" viewBox="0 0 64 64" aria-hidden="true"><rect class="logo-dasar" x="4" y="4" width="56" height="56" rx="17" fill="#173A2E"/><rect class="logo-tiang" x="17" y="16" width="8" height="32" rx="4" fill="#FAF8F1"/><rect class="logo-tiang" x="39" y="16" width="8" height="32" rx="4" fill="#FAF8F1"/><rect x="21" y="29" width="22" height="6.5" rx="3.25" fill="#9CC45A"/><circle cx="32" cy="19.5" r="4.2" fill="#9CC45A"/></svg>
            Hadira
        </div>
        <p class="pil"><span class="teks-kendala">Ada kendala?</span> <a href="{{ route('login', ['bantuan' => 'hr']) }}">Hubungi HR</a></p>
    </header>

    <main>
        {{-- data-galat memberi tahu JS supaya Tunas ikut layu saat masuk gagal --}}
        <div class="panggung" id="panggung" data-galat="{{ $errors->any() ? '1' : '0' }}">
            <x-tunas />

            <p class="gelembung" id="gelembung" aria-hidden="true"></p>

            <form class="kartu" id="form-masuk" action="{{ route('login.store') }}" method="POST">
                @csrf
                <h1 id="sapaan">Selamat datang</h1>
                <p class="sub">Masuk untuk mulai absen hari ini.</p>

                @if ($errors->any())
                    <div class="galat tampil" role="alert">{{ $errors->first() }}</div>
                @elseif (($bantuan ?? null) === 'hr')
                    <div class="galat tampil info" role="status">Hubungi tim HR di <strong>hr@hadira.id</strong> jika mengalami kendala akses akun.</div>
                @elseif (($bantuan ?? null) === 'sandi')
                    <div class="galat tampil info" role="status">Untuk mengatur ulang kata sandi, hubungi HR di <strong>hr@hadira.id</strong>.</div>
                @endif

                <label class="judul" for="email">Email kantor</label>
                <div class="isian">
                    <input id="email" name="email" type="email" value="{{ old('email', $modeDemo ? $emailDemo : '') }}" autocomplete="username" inputmode="email" placeholder="nama@hadira.id" required>
                </div>

                <label class="judul" for="password">Kata sandi</label>
                <div class="isian sandi">
                    <input id="password" name="password" type="password" @if ($modeDemo) value="{{ $sandiDemo }}" @endif autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                    {{-- Disembunyikan sampai JavaScript siap, karena tanpa JS tombol ini tidak berfungsi --}}
                    <button type="button" class="mata-sandi" id="lihat-sandi" aria-pressed="false" aria-label="Tampilkan kata sandi" hidden>
                        <svg class="ikon-buka" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="ikon-tutup" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.9 8.3 2 12 2 12s3.5 7 10 7a9.8 9.8 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>

                <div class="baris">
                    <label><input type="checkbox" name="ingat" value="1" @checked(old('ingat', true))> Ingat saya</label>
                    <a href="{{ route('login', ['bantuan' => 'sandi']) }}">Lupa kata sandi?</a>
                </div>

                <button type="submit" class="tombol">
                    Masuk
                    <span class="bulat"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                </button>

                @if ($modeDemo)
                    <p class="demo">Akun demo: <b>ayu.lestari@hadira.id</b> atau <b>admin@hadira.id</b>, kata sandi <b>{{ $sandiDemo }}</b></p>
                @endif
            </form>
        </div>
    </main>
</div>

<script src="{{ asset('js/login-tunas.js') }}?v={{ @filemtime(public_path('js/login-tunas.js')) }}" defer></script>
@endsection
