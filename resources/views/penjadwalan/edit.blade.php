@extends('layouts.app')
@section('title', 'Ubah Jadwal · Hadira')
@section('heading', $penjadwalan->sudah_lewat ? 'Catat Ketidakhadiran' : 'Ubah Jadwal')
@section('subheading', $penjadwalan->pengguna->nama.', '.$penjadwalan->tanggal->translatedFormat('l, j F Y').($penjadwalan->sudah_lewat ? ', '.$penjadwalan->jadwal->nama.' ('.$penjadwalan->jadwal->rentang_jam.')' : '').'.')

@php
    $lewat = $penjadwalan->sudah_lewat;
    $pilihanStatus = $lewat
        ? $statuses->whereIn('nama', ['Izin', 'Sakit'])
        : $statuses;
    $labelStatus = fn (string $nama): string => match (true) {
        str_starts_with($nama, 'Hadir') && str_contains($nama, 'rumah') => 'Kerja dari rumah',
        str_starts_with($nama, 'Hadir') => 'Kerja di kantor',
        default => $nama,
    };
@endphp

@section('content')
@if ($lewat)
    <div class="alert alert-info" role="status">
        <x-icon name="info" :size="18" />
        <div>Tanggal ini sudah lewat tanpa absen. Jadwal hanya dapat dicatat sebagai <strong>Izin atau Sakit</strong> dengan dasar yang jelas, misalnya surat dokter. Jam kerja dan tanggal tidak dapat diubah.</div>
    </div>
@endif

<form class="card form-sempit" action="{{ route('penjadwalan.update', $penjadwalan) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="form-grid">
        @unless ($lewat)
        <div class="field">
            <label for="tanggal">Tanggal</label>
            <div class="control">
                <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $penjadwalan->tanggal->format('Y-m-d')) }}" min="{{ today()->toDateString() }}" required>
            </div>
            @error('tanggal') <small class="field-error">{{ $message }}</small> @enderror
        </div>
        <div class="field">
            <label for="jadwal_id">Jam kerja</label>
                <div class="control select">
                    <select id="jadwal_id" name="jadwal_id" required>
                        @foreach ($jadwals as $j)
                            <option value="{{ $j->id }}" @selected((int) old('jadwal_id', $penjadwalan->jadwal_id) === $j->id)>
                                {{ $j->nama }} ({{ $j->rentang_jam }})
                            </option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" :size="16" />
                </div>
        </div>
        @endunless
        <div class="field">
            <label for="status_id">{{ $lewat ? 'Catat sebagai' : 'Tempat kerja' }}</label>
            <div class="control select">
                <select id="status_id" name="status_id" required>
                    @foreach ($pilihanStatus as $s)
                        <option value="{{ $s->id }}" @selected((int) old('status_id', $penjadwalan->status_id) === $s->id)>{{ $labelStatus($s->nama) }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" :size="16" />
            </div>
            @error('status_id') <small class="field-error">{{ $message }}</small> @enderror
        </div>
        <div class="field full">
            <label for="catatan">{{ $lewat ? 'Dasar pencatatan' : 'Catatan' }} @unless ($lewat)<span class="opsional">opsional, terlihat oleh karyawan</span>@endunless</label>
            <div class="control">
                <input id="catatan" type="text" name="catatan" maxlength="255" value="{{ old('catatan', $penjadwalan->catatan) }}" placeholder="{{ $lewat ? 'Contoh: surat dokter tgl. 12/11' : 'Contoh: Rapat proyek di kantor klien' }}" @required($lewat)>
            </div>
            @error('catatan') <small class="field-error">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="form-actions">
        <small></small>
        <div class="group">
            <a href="{{ route('penjadwalan.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
        </div>
    </div>
</form>
@endsection
