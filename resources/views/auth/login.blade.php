@extends('layouts.base')
@section('title', 'Masuk · Hadira')

@php
    $peranAktif = old('peran', $peran ?? 'karyawan');
    // Akun demo selalu ditampilkan & diisikan otomatis supaya tim mudah mencoba aplikasi.
    // Hapus bagian ini sebelum aplikasi dipakai sungguhan.
    $modeDemo = true;
    $emailDemo = $peranAktif === 'admin' ? 'admin@hadira.id' : 'ayu.lestari@hadira.id';
    $sandiDemo = 'password123';
@endphp

@section('body')
<div class="login">
    <section class="login-hero">
        <div class="brand">
            <x-logo />
            <span class="brand-text"><span class="brand-name">Hadira</span><span class="brand-sub">ABSENSI</span></span>
        </div>

        <div class="eyebrow">Sistem absensi karyawan</div>
        <h1>Absen masuk, pulang,<br>dan izin di satu aplikasi.</h1>
        <p class="lead">Kehadiran tercatat beserta lokasinya. Izin, sakit, dan cuti diajukan lewat aplikasi dan disetujui admin.</p>

        {{-- Ilustrasi + badge dibungkus supaya ukurannya ikut tinggi layar dan tidak menutupi teks --}}
        <div class="login-art">
            <img class="login-illu" src="{{ asset('images/login-illustration.png') }}" alt="">
            <div class="login-badge">
                <span class="tick"><x-icon name="check" :size="17" :stroke="2.4" /></span>
                <div><strong>Absen masuk tercatat</strong><small>07.52 WIB · Kantor Pusat</small></div>
            </div>
        </div>
        <p class="login-slogan">Kantor Pusat · Kartasura, Sukoharjo</p>
    </section>

    <section class="login-main">
        <p class="login-help">
            Ada kendala?
            <a href="{{ route('login', ['peran' => $peranAktif, 'bantuan' => 'hr']) }}">Hubungi HR</a>
        </p>

        {{-- Logo untuk layar kecil (panel kiri disembunyikan di bawah 1200px) --}}
        <div class="brand login-mobile-brand">
            <x-logo />
            <span class="brand-text"><span class="brand-name">Hadira</span><span class="brand-sub">ABSENSI</span></span>
        </div>

        <form class="login-form" action="{{ route('login.store') }}" method="POST">
            @csrf
            <input type="hidden" name="peran" value="{{ $peranAktif }}">

            <h1>Selamat datang kembali</h1>
            <p class="sub">Masuk untuk mulai absen hari ini.</p>

            @if (($bantuan ?? null) === 'hr')
                <div class="alert alert-info" style="margin-top:18px" role="status">
                    <x-icon name="info" :size="18" />
                    <div>Hubungi tim HR di <strong>hr@hadira.id</strong> jika mengalami kendala akses akun.</div>
                </div>
            @elseif (($bantuan ?? null) === 'sandi')
                <div class="alert alert-info" style="margin-top:18px" role="status">
                    <x-icon name="help" :size="18" />
                    <div>Untuk mengatur ulang kata sandi akun kantor, hubungi HR di <strong>hr@hadira.id</strong>.</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" style="margin-top:18px" role="alert">
                    <x-icon name="alert" :size="18" />
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <div class="role-tabs" role="tablist" aria-label="Pilih peran masuk">
                <a href="{{ route('login', ['peran' => 'karyawan']) }}" class="{{ $peranAktif === 'karyawan' ? 'active' : '' }}" role="tab" aria-selected="{{ $peranAktif === 'karyawan' ? 'true' : 'false' }}">
                    <x-icon name="user" :size="18" />Karyawan
                </a>
                <a href="{{ route('login', ['peran' => 'admin']) }}" class="{{ $peranAktif === 'admin' ? 'active' : '' }}" role="tab" aria-selected="{{ $peranAktif === 'admin' ? 'true' : 'false' }}">
                    <x-icon name="shield" :size="18" />Admin
                </a>
            </div>

            <div class="field">
                <label for="email">Email kantor</label>
                <div class="control">
                    <x-icon name="mail" :size="18" />
                    <input id="email" name="email" type="email" value="{{ old('email', $modeDemo ? $emailDemo : '') }}" placeholder="nama@hadira.id" autocomplete="email" required>
                </div>
            </div>

            <div class="field">
                <label for="password">Kata sandi</label>
                {{-- Tombol mata tanpa JavaScript: checkbox mengubah tampilan sandi lewat CSS, ketikan tidak hilang --}}
                <div class="control control-sandi">
                    <x-icon name="lock" :size="18" />
                    <input id="password" name="password" type="text" class="input-sandi" @if ($modeDemo) value="{{ $sandiDemo }}" @endif autocomplete="current-password" autocapitalize="off" spellcheck="false" placeholder="Masukkan kata sandi" required>
                    <input id="lihat-sandi" type="checkbox" class="toggle-sandi">
                    <label for="lihat-sandi" class="toggle-eye" title="Tampilkan atau sembunyikan kata sandi">
                        <span class="saat-tersembunyi"><x-icon name="eye-off" :size="18" /><span class="sr-only">Tampilkan kata sandi</span></span>
                        <span class="saat-terlihat"><x-icon name="eye" :size="18" /><span class="sr-only">Sembunyikan kata sandi</span></span>
                    </label>
                </div>
            </div>

            <div class="login-row">
                <label><input class="check" type="checkbox" name="ingat" value="1" @checked(old('ingat', true))> Ingat saya</label>
                <a href="{{ route('login', ['peran' => $peranAktif, 'bantuan' => 'sandi']) }}">Lupa kata sandi?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <x-icon name="arrow-right" :size="18" />Masuk sebagai {{ $peranAktif === 'admin' ? 'Admin' : 'Karyawan' }}
            </button>

            @if ($peranAktif === 'karyawan')
                <a href="{{ route('login', ['peran' => 'admin']) }}" class="admin-link">
                    <x-icon name="shield" :size="16" />Masuk sebagai Admin
                </a>
            @else
                <a href="{{ route('login', ['peran' => 'karyawan']) }}" class="admin-link">
                    <x-icon name="user" :size="16" />Masuk sebagai Karyawan
                </a>
            @endif

            @if ($modeDemo)
                <p class="login-note">
                    Akun demo. Karyawan: <strong>ayu.lestari@hadira.id</strong> · Admin: <strong>admin@hadira.id</strong> · Sandi: <strong>{{ $sandiDemo }}</strong>
                </p>
            @endif
        </form>

        <p class="login-copy">© {{ now()->year }} Hadira</p>
    </section>
</div>
@endsection
