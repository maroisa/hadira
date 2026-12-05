@extends('layouts.app')
@section('title', 'Tugaskan Jadwal · Hadira')
@section('heading', 'Tugaskan Jadwal')
@section('subheading', 'Pilih karyawan, tanggal, dan jam kerjanya. Bisa beberapa orang sekaligus.')

@php
    // "Pilih semua" berupa tautan (?semua=1), karena halaman admin sengaja dibuat tanpa JavaScript
    $semua = request()->boolean('semua');
    $terpilih = $semua ? $penggunas->pluck('id')->all() : array_map('intval', (array) old('pengguna_id', []));
    // Nama status di basis data ("Hadir (di kantor)") dibuat lebih jelas untuk pilihan tempat kerja
    $labelStatus = fn (string $nama): string => match (true) {
        str_starts_with($nama, 'Hadir') && str_contains($nama, 'rumah') => 'Kerja dari rumah',
        str_starts_with($nama, 'Hadir') => 'Kerja di kantor',
        default => $nama,
    };
    $statusHadir = $statuses->filter(fn ($s) => str_starts_with($s->nama, 'Hadir'));
    $statusLain = $statuses->reject(fn ($s) => str_starts_with($s->nama, 'Hadir'));
@endphp

@section('content')
<form class="card form-sempit" action="{{ route('penjadwalan.store') }}" method="POST">
    @csrf

    <fieldset class="form-bagian">
        <legend>Karyawan</legend>
        <p class="pilih-pintas">
            @if ($semua)
                <a href="{{ route('penjadwalan.create') }}" class="tautan-teks">Kosongkan pilihan</a>
            @else
                <a href="{{ route('penjadwalan.create', ['semua' => 1]) }}" class="tautan-teks">Pilih semua ({{ $penggunas->count() }})</a>
            @endif
        </p>
        <div class="pilih-karyawan">
            @foreach ($penggunas as $p)
                <label>
                    <input class="check" type="checkbox" name="pengguna_id[]" value="{{ $p->id }}" @checked(in_array($p->id, $terpilih, true))>
                    <span><strong>{{ $p->nama }}</strong><small>{{ $p->label_departemen }}</small></span>
                </label>
            @endforeach
        </div>
        @error('pengguna_id')<small class="field-error">Pilih minimal satu karyawan.</small>@enderror
    </fieldset>

    <fieldset class="form-bagian">
        <legend>Tanggal</legend>
        <div class="form-grid">
            <div class="field">
                <label for="tanggal">Mulai</label>
                <div class="control">
                    <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" min="{{ today()->toDateString() }}" required>
                </div>
                @error('tanggal')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="field">
                <label for="tanggal_selesai">Sampai <span class="opsional">kosongkan untuk satu hari</span></label>
                <div class="control">
                    <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" min="{{ today()->toDateString() }}">
                </div>
                @error('tanggal_selesai')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <label class="field full check-baris">
                <input type="hidden" name="lewati_akhir_pekan" value="0">
                <input class="check" type="checkbox" name="lewati_akhir_pekan" value="1" @checked(old('lewati_akhir_pekan', '1') === '1')>
                Lewati Sabtu dan Minggu
            </label>
        </div>
    </fieldset>

    <fieldset class="form-bagian">
        <legend>Jam dan tempat kerja</legend>
        <div class="form-grid">
            <div class="field">
                <label for="jadwal_id">Jam kerja</label>
                <div class="control select">
                    <select id="jadwal_id" name="jadwal_id" required>
                        @foreach ($jadwals as $j)
                            <option value="{{ $j->id }}" @selected((int) old('jadwal_id') === $j->id)>{{ $j->nama }} ({{ $j->rentang_jam }})</option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" :size="16" />
                </div>
            </div>
            <div class="field">
                <label for="status_id">Tempat kerja</label>
                <div class="control select">
                    <select id="status_id" name="status_id" required>
                        @foreach ($statusHadir as $s)
                            <option value="{{ $s->id }}" @selected((int) old('status_id') === $s->id)>{{ $labelStatus($s->nama) }}</option>
                        @endforeach
                        @if ($statusLain->isNotEmpty())
                            <optgroup label="Tidak masuk">
                                @foreach ($statusLain as $s)
                                    <option value="{{ $s->id }}" @selected((int) old('status_id') === $s->id)>{{ $s->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <x-icon name="chevron-down" :size="16" />
                </div>
                @error('status_id')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="field full">
                <label for="catatan">Catatan <span class="opsional">opsional, terlihat oleh karyawan</span></label>
                <div class="control">
                    <input id="catatan" type="text" name="catatan" value="{{ old('catatan') }}" maxlength="255" placeholder="Contoh: Rapat proyek di kantor klien">
                </div>
            </div>
        </div>
    </fieldset>

    <div class="form-actions">
        <small>Tanggal yang sudah punya jadwal untuk karyawan itu dilewati.</small>
        <div class="group">
            <a href="{{ route('penjadwalan.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan jadwal</button>
        </div>
    </div>
</form>
@endsection
