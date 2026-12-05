@extends('layouts.base')

@php
    $penggunaAktif = auth()->user();
@endphp

@section('body')
<div class="app">
    {{-- Menu HP/tablet (tanpa JavaScript): checkbox ini membuka-tutup sidebar di layar < 860px --}}
    <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true">
    @include('partials.sidebar')
    <label for="nav-toggle" class="nav-overlay" aria-hidden="true"></label>

    <div class="main">
        <header class="page-head">
            <label for="nav-toggle" class="menu-btn" aria-label="Buka menu">
                <x-icon name="menu" :size="22" />
            </label>
            {{-- Logo hanya tampil di bar atas versi HP/tablet --}}
            <a href="{{ route('dashboard') }}" class="page-brand" aria-label="Hadira, ke Beranda">
                <x-logo :size="30" /><span>Hadira</span>
            </a>
            <div class="page-title">
                <h1>@yield('heading')</h1>
                @hasSection('subheading')
                    <p>@yield('subheading')</p>
                @endif
            </div>
            <div class="head-actions">
                @hasSection('head_action')
                    <div class="head-cta">@yield('head_action')</div>
                @endif

                <details class="popover-wrap">
                    <summary class="bell {{ $notifikasiBaru === 0 ? 'kosong' : '' }}" aria-label="Notifikasi ({{ $notifikasiBaru }} baru)" @if ($notifikasiBaru > 0 && ! $penggunaAktif->adalahAdmin()) data-tandai-dibaca="{{ route('notifikasi.dibaca') }}" data-token="{{ csrf_token() }}" @endif>
                        <x-icon name="bell" :size="20" />
                    </summary>
                    <div class="popover-panel">
                        <h4>Notifikasi</h4>
                        @forelse ($notifikasi as $item)
                            <a href="{{ $item['url'] }}" @class(['notif-item', 'baru' => $item['baru']])>{{ $item['teks'] }}</a>
                        @empty
                            <p>Tidak ada notifikasi baru.</p>
                        @endforelse
                    </div>
                </details>
                @if ($notifikasiBaru > 0 && ! $penggunaAktif->adalahAdmin())
                    <script src="{{ asset('js/notifikasi.js') }}?v={{ @filemtime(public_path('js/notifikasi.js')) }}" defer></script>
                @endif

                <a href="{{ route('profil.edit') }}" class="user-pill">
                    <span class="avatar">{{ $penggunaAktif->inisial }}</span>
                    <div class="meta">
                        <strong>{{ $penggunaAktif->nama }}</strong>
                        <small>{{ $penggunaAktif->label_posisi }}</small>
                    </div>
                </a>
            </div>
        </header>

        <main class="page-body">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@endsection
