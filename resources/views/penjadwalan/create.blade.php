@extends('layouts.app')
@section('title', 'Tugaskan Jadwal · Hadira')
@section('heading', 'Tugaskan Jadwal Karyawan')
@section('subheading', 'Pilih satu atau beberapa karyawan untuk dijadwalkan sekaligus.')

@section('head_action')
    <a href="{{ route('penjadwalan.index') }}" class="btn btn-outline btn-sm">
        <x-icon name="arrow-left" :size="16" />Kembali
    </a>
@endsection

@section('content')
<form class="card" action="{{ route('penjadwalan.store') }}" method="POST">
    @csrf
    <div class="form-grid">
        <div class="field">
            <label for="tanggal">Tanggal mulai</label>
            <div class="control">
                <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" min="{{ today()->toDateString() }}" required>
            </div>
        </div>
        <div class="field">
            <label for="tanggal_selesai">Tanggal selesai (opsional, maks. 31 hari)</label>
            <div class="control">
                <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" min="{{ today()->toDateString() }}">
            </div>
        </div>
        <div class="field">
            <label for="jadwal_id">Jadwal kerja</label>
            <div class="control">
                <select id="jadwal_id" name="jadwal_id" required>
                    @foreach ($jadwals as $j)
                        <option value="{{ $j->id }}" @selected((int) old('jadwal_id') === $j->id)>
                            {{ $j->nama }} ({{ $j->rentang_jam }})
                        </option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" :size="16" />
            </div>
        </div>
        <div class="field">
            <label for="status_id">Status kehadiran</label>
            <div class="control">
                <select id="status_id" name="status_id" required>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->id }}" @selected((int) old('status_id') === $s->id)>{{ $s->nama }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" :size="16" />
            </div>
        </div>
        <div class="field full">
            <label for="catatan">Catatan (opsional)</label>
            <div class="control">
                <input id="catatan" type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Contoh: Penugasan proyek / keterangan izin">
            </div>
        </div>

        <div class="field full">
            <label>Pilih karyawan</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:10px;padding:14px;border:1px solid var(--line);border-radius:var(--radius-md)">
                @php
                    $terpilih = array_map('intval', (array) old('pengguna_id', []));
                @endphp
                @foreach ($penggunas as $p)
                    <label style="display:flex;align-items:center;gap:10px;margin:0;cursor:pointer;font-weight:400">
                        <input class="check" type="checkbox" name="pengguna_id[]" value="{{ $p->id }}" @checked(in_array($p->id, $terpilih, true))>
                        <span><strong>{{ $p->nama }}</strong> <small class="muted">({{ $p->label_departemen }})</small></span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="form-actions">
        <small>Tanggal yang sudah memiliki jadwal untuk karyawan tersebut akan dilewati otomatis.</small>
        <div class="group">
            <a href="{{ route('penjadwalan.index') }}" class="btn btn-outline btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm">Simpan penjadwalan</button>
        </div>
    </div>
</form>
@endsection
