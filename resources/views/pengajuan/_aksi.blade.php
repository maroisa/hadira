{{-- Tombol keputusan pengajuan. Dipakai di Beranda admin dan halaman Pengajuan supaya urutan dan isinya sama.
     Tolak di kiri (sekunder), Setujui di kanan (utama). Alasan penolakan ikut terlihat oleh karyawan. --}}
<div class="approve-actions">
    <details class="popover-wrap">
        <summary class="btn btn-outline btn-xs">Tolak</summary>
        <form class="popover-panel" action="{{ route('pengajuan.tolak', $pengajuan) }}" method="POST">
            @csrf
            @method('PATCH')
            <h4>Tolak pengajuan {{ \Illuminate\Support\Str::of($pengajuan->pengguna->nama)->words(1, '') }}?</h4>
            <div class="control sm" style="margin:8px 0 6px">
                <input type="text" name="catatan_admin" maxlength="150" placeholder="Alasan penolakan" aria-label="Alasan penolakan">
            </div>
            <small class="popover-catatan">Alasan ini dibaca oleh karyawan.</small>
            <button type="submit" class="btn btn-danger btn-xs btn-block">Ya, tolak</button>
        </form>
    </details>
    <form action="{{ route('pengajuan.setujui', $pengajuan) }}" method="POST">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-teal btn-xs"><x-icon name="check" :size="15" :stroke="2.4" />Setujui</button>
    </form>
</div>
