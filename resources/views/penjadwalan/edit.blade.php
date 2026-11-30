@extends('layouts.app')
@section('title', 'Ubah Penjadwalan · Hadira')
@section('heading', $penjadwalan->sudah_lewat ? 'Catat Ketidakhadiran' : 'Ubah Penjadwalan')
@section('subheading', 'Jadwal ' . $penjadwalan->pengguna->nama . ' · ' . $penjadwalan->tanggal->translatedFormat('l, d F Y') . '.')

@section('head_action')
    <a href="{{ route('penjadwalan.index') }}" class="btn btn-outline btn-sm">
        <x-icon name="arrow-left" :size="16" />Kembali
    </a>
@endsection

@php
    $lewat = $penjadwalan->sudah_lewat;
    $pilihanStatus = $lewat
        ? $statuses->whereIn('nama', ['Izin', 'Sakit'])
        : $statuses;
@endphp

@section('content')
@if ($lewat)
    <div class="alert alert-info" role="status">
        <x-icon name="info" :size="18" />
        <div>Tanggal ini sudah lewat tanpa absen. Jadwal hanya dapat dicatat sebagai <strong>Izin atau Sakit</strong> dengan dasar yang jelas, misalnya surat dokter. Jam kerja dan tanggal tidak dapat diubah.</div>
    </div>
@endif

<form class="card" action="{{ route('penjadwalan.update', $penjadwalan) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="form-grid">
        <div class="field">
            <label>Karyawan</label>
            <div class="control readonly">
                <input type="text" value="{{ $penjadwalan->pengguna->nama }}" readonly>
            </div>
        </div>
        <div class="field">
            <label for="tanggal">Tanggal</label>
            @if ($lewat)
                <div class="control readonly">
                    <input id="tanggal" type="text" value="{{ $penjadwalan->tanggal->translatedFormat('d F Y') }}" readonly>
                </div>
            @else
                <div class="control">
                    <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $penjadwalan->tanggal->format('Y-m-d')) }}" min="{{ today()->toDateString() }}" required>
                </div>
                @error('tanggal') <small class="field-error">{{ $message }}</small> @enderror
            @endif
        </div>
        <div class="field">
            <label for="jadwal_id">Jadwal kerja</label>
            @if ($lewat)
                <div class="control readonly">
                    <input id="jadwal_id" type="text" value="{{ $penjadwalan->jadwal->nama }} ({{ $penjadwalan->jadwal->rentang_jam }})" readonly>
                </div>
            @else
                <div class="control">
                    <select id="jadwal_id" name="jadwal_id" required>
                        @foreach ($jadwals as $j)
                            <option value="{{ $j->id }}" @selected((int) old('jadwal_id', $penjadwalan->jadwal_id) === $j->id)>
                                {{ $j->nama }} ({{ $j->rentang_jam }})
                            </option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" :size="16" />
                </div>
            @endif
        </div>
        <div class="field">
            <label for="status_id">{{ $lewat ? 'Catat sebagai' : 'Status jadwal' }}</label>
            <div class="control">
                <select id="status_id" name="status_id" required>
                    @foreach ($pilihanStatus as $s)
                        <option value="{{ $s->id }}" @selected((int) old('status_id', $penjadwalan->status_id) === $s->id)>{{ $s->nama }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" :size="16" />
            </div>
            @error('status_id') <small class="field-error">{{ $message }}</small> @enderror
        </div>
        <div class="field full">
            <label for="catatan">{{ $lewat ? 'Dasar pencatatan' : 'Catatan' }}</label>
            <div class="control">
                <input id="catatan" type="text" name="catatan" maxlength="255" value="{{ old('catatan', $penjadwalan->catatan) }}" placeholder="{{ $lewat ? 'Contoh: surat dokter tgl. 12/11' : 'Opsional' }}" @required($lewat)>
            </div>
            @error('catatan') <small class="field-error">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="form-actions">
        <small>Jadwal yang sudah diabsen karyawan terkunci dan tidak dapat diubah.</small>
        <div class="group">
            <a href="{{ route('penjadwalan.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
        </div>
    </div>
</form>
@endsection
