<?php

use App\Models\Jabatan;
use App\Models\Jadwal;
use App\Models\Kehadiran;
use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use App\Models\StatusJadwal;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (['admin', 'manager', 'karyawan'] as $nama) {
        Jabatan::query()->create(['nama' => $nama]);
    }

    $this->jadwal = Jadwal::query()->create([
        'nama' => 'Jam Normal',
        'jam_masuk' => '08:00:00',
        'jam_pulang' => '17:00:00',
    ]);

    $this->status = collect(['Hadir (di kantor)', 'Hadir (dari rumah)', 'Izin', 'Sakit', 'Cuti'])
        ->mapWithKeys(fn (string $nama): array => [$nama => StatusJadwal::query()->create(['nama' => $nama])]);

    $this->karyawan = Pengguna::factory()->create();
    $this->admin = Pengguna::factory()->admin()->create();

    $this->jadwalPada = fn (string $tanggal, string $status = 'Hadir (di kantor)'): PenjadwalanPengguna => PenjadwalanPengguna::query()->create([
        'pengguna_id' => $this->karyawan->id,
        'jadwal_id' => $this->jadwal->id,
        'status_id' => $this->status[$status]->id,
        'tanggal' => $tanggal,
    ]);
});

test('pengajuan karyawan tidak mengubah riwayat sebelum disetujui dan hanya admin yang dapat memproses', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu
    $kemarin = today()->subDay()->toDateString();
    $jadwalKemarin = ($this->jadwalPada)($kemarin);

    // Sakit boleh diajukan mundur, tetapi riwayat "Tanpa Keterangan" tetap sampai admin menyetujui.
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Sakit', 'tanggal_mulai' => $kemarin, 'alasan' => 'Demam, ada surat dokter'])
        ->assertSessionHasNoErrors();

    expect($jadwalKemarin->fresh()->load('status', 'kehadiran')->status_tampil)->toBe('Tanpa Keterangan');

    $pengajuan = PengajuanIzin::query()->sole();

    $this->actingAs($this->karyawan)
        ->patch(route('pengajuan.setujui', $pengajuan))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->patch(route('pengajuan.setujui', $pengajuan))
        ->assertSessionHas('success');

    expect($jadwalKemarin->fresh()->load('status', 'kehadiran')->status_tampil)->toBe('Sakit')
        ->and($pengajuan->fresh()->status)->toBe(PengajuanIzin::DISETUJUI)
        ->and($pengajuan->fresh()->diproses_oleh)->toBe($this->admin->id);

    $this->actingAs($this->admin)
        ->get(route('pengajuan.index', ['status' => PengajuanIzin::DISETUJUI]))
        ->assertOk()
        ->assertSee('Demam, ada surat dokter')
        ->assertDontSee('<script', false);

    $this->actingAs($this->karyawan)
        ->get(route('kehadiran.index'))
        ->assertOk()
        ->assertSee('Disetujui');

    // Pengajuan yang sudah diproses tidak dapat diproses ulang.
    $this->actingAs($this->admin)
        ->patch(route('pengajuan.tolak', $pengajuan))
        ->assertSessionHasErrors('pengajuan');
});

test('izin dan cuti tidak boleh untuk tanggal lampau, tidak boleh bentrok, dan ditolak bila sudah absen', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Izin', 'tanggal_mulai' => today()->subDay()->toDateString(), 'alasan' => 'Telat lapor'])
        ->assertSessionHasErrors('tanggal_mulai');

    $hariIni = ($this->jadwalPada)(today()->toDateString());
    Kehadiran::query()->create(['penjadwalan_pengguna_id' => $hariIni->id, 'waktu_masuk' => now()]);

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Izin', 'tanggal_mulai' => today()->toDateString(), 'alasan' => 'Pulang cepat'])
        ->assertSessionHasErrors('tanggal_mulai');

    $lusa = today()->addDays(2)->toDateString();
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Izin', 'tanggal_mulai' => $lusa, 'alasan' => 'Urusan bank'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Cuti', 'tanggal_mulai' => $lusa, 'alasan' => 'Liburan'])
        ->assertSessionHasErrors('tanggal_mulai');

    expect(PengajuanIzin::query()->count())->toBe(1);
});

test('sisa cuti hanya berkurang oleh cuti yang disetujui, bukan oleh izin', function (): void {
    config(['absensi.jatah_cuti' => 3]);
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu

    PengajuanIzin::factory()->for($this->karyawan)->jenis('Izin')->disetujui()->create();
    ($this->jadwalPada)(today()->addDays(5)->toDateString(), 'Izin');
    ($this->jadwalPada)(today()->addDays(6)->toDateString(), 'Cuti');

    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertViewHas('ringkasan', fn (array $ringkasan): bool => $ringkasan['sisa_cuti'] === 2);

    // Jatah 3, terpakai 1: pengajuan 3 hari kerja (Senin-Rabu) melebihi sisa.
    $mulai = Carbon::parse('2026-12-07');
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), [
            'jenis' => 'Cuti',
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $mulai->copy()->addDays(2)->toDateString(),
            'alasan' => 'Pulang kampung',
        ])
        ->assertSessionHasErrors('tanggal_selesai');
});

test('absen pulang hanya di hari yang sama dan hari lampau tanpa absen pulang ditandai', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu
    $kemarin = ($this->jadwalPada)(today()->subDay()->toDateString());
    $kehadiranKemarin = Kehadiran::query()->create([
        'penjadwalan_pengguna_id' => $kemarin->id,
        'waktu_masuk' => today()->subDay()->setTime(8, 0),
    ]);

    $this->actingAs($this->karyawan)
        ->patch(route('kehadiran.keluar', $kehadiranKemarin))
        ->assertSessionHasErrors('absen');

    expect($kehadiranKemarin->fresh()->waktu_keluar)->toBeNull()
        ->and($kemarin->fresh()->load('kehadiran')->lupa_absen_pulang)->toBeTrue()
        ->and($kemarin->fresh()->load('kehadiran')->keterangan)->toBe('Tidak absen pulang');
});

test('absen masuk ditutup setelah jam pulang', function (): void {
    $hariIni = ($this->jadwalPada)(today()->toDateString());

    $this->travelTo(today()->setTime(17, 30));
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.masuk', $hariIni))
        ->assertSessionHasErrors('absen');
});

test('absen kerja di kantor dikunci radius dari titik kantor', function (): void {
    config(['absensi.kantor_lat' => -7.5569, 'absensi.kantor_lng' => 110.7712, 'absensi.radius_meter' => 50]);
    $this->travelTo(Carbon::parse('2026-11-25 08:30')); // Rabu
    $hariIni = ($this->jadwalPada)('2026-11-25');

    // Sekitar 220 m dari kantor dengan GPS akurat: ditolak.
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.masuk', $hariIni), ['latitude' => -7.5589, 'longitude' => 110.7712, 'akurasi' => 10])
        ->assertSessionHasErrors('absen');
    expect($hariIni->fresh()->kehadiran)->toBeNull();

    // Sekitar 11 m dari kantor: valid, koordinat tersimpan.
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.masuk', $hariIni), ['latitude' => -7.5570, 'longitude' => 110.7712, 'akurasi' => 12])
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('warning');

    $kehadiran = $hariIni->fresh()->kehadiran;
    expect($kehadiran->status_lokasi_masuk)->toBe(Kehadiran::LOKASI_VALID)
        ->and($kehadiran->lat_masuk)->toBe(-7.557)
        ->and($kehadiran->akurasi_masuk)->toBe(12)
        ->and($kehadiran->lokasi_masuk)->toBe('Kantor Pusat');

    // Absen pulang memakai aturan yang sama: di luar radius ditolak.
    $this->travelTo(Carbon::parse('2026-11-25 17:05'));
    $this->actingAs($this->karyawan)
        ->patch(route('kehadiran.keluar', $kehadiran), ['latitude' => -7.5600, 'longitude' => 110.7712, 'akurasi' => 8])
        ->assertSessionHasErrors('absen');
    $this->actingAs($this->karyawan)
        ->patch(route('kehadiran.keluar', $kehadiran), ['latitude' => -7.5569, 'longitude' => 110.7713, 'akurasi' => 8])
        ->assertSessionHasNoErrors();

    expect($kehadiran->fresh()->status_lokasi_keluar)->toBe(Kehadiran::LOKASI_VALID);
});

test('absen kantor tanpa lokasi atau dengan gps tidak akurat tetap tercatat tetapi ditandai', function (): void {
    config(['absensi.kantor_lat' => -7.5569, 'absensi.kantor_lng' => 110.7712]);
    $this->travelTo(Carbon::parse('2026-11-25 08:30'));
    $tanpaLokasi = ($this->jadwalPada)('2026-11-25');

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.masuk', $tanpaLokasi))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('warning');
    expect($tanpaLokasi->fresh()->kehadiran->status_lokasi_masuk)->toBe(Kehadiran::LOKASI_TIDAK_TERVERIFIKASI);

    // GPS laptop dengan akurasi 800 m, walau titiknya jauh, tidak langsung ditolak.
    $karyawanLain = Pengguna::factory()->create();
    $jadwalLain = PenjadwalanPengguna::query()->create([
        'pengguna_id' => $karyawanLain->id,
        'jadwal_id' => $this->jadwal->id,
        'status_id' => $this->status['Hadir (di kantor)']->id,
        'tanggal' => '2026-11-25',
    ]);
    $this->actingAs($karyawanLain)
        ->post(route('kehadiran.masuk', $jadwalLain), ['latitude' => -7.5700, 'longitude' => 110.7900, 'akurasi' => 800])
        ->assertSessionHasNoErrors();
    expect($jadwalLain->fresh()->kehadiran->status_lokasi_masuk)->toBe(Kehadiran::LOKASI_TIDAK_TERVERIFIKASI);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertSee('Tidak terverifikasi')
        ->assertViewHas('ringkasan', fn (array $ringkasan): bool => $ringkasan['lokasi_belum_valid'] === 2);
});

test('absen dari rumah mencatat koordinat tanpa batas jarak', function (): void {
    config(['absensi.kantor_lat' => -7.5569, 'absensi.kantor_lng' => 110.7712]);
    $this->travelTo(Carbon::parse('2026-11-25 08:30'));
    $wfh = ($this->jadwalPada)('2026-11-25', 'Hadir (dari rumah)');

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.masuk', $wfh), ['latitude' => -7.6500, 'longitude' => 110.9000, 'akurasi' => 20])
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('warning');

    $kehadiran = $wfh->fresh()->kehadiran;
    expect($kehadiran->status_lokasi_masuk)->toBe(Kehadiran::LOKASI_WFH)
        ->and($kehadiran->lat_masuk)->toBe(-7.65)
        ->and($kehadiran->lokasi_masuk)->toBe('Dari rumah');

    $this->actingAs($this->admin)
        ->get(route('kehadiran.index', ['bulan' => '2026-11']))
        ->assertSee('https://www.google.com/maps?q=-7.65,110.9', false);
});

test('hanya beranda karyawan yang memuat skrip lokasi', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 08:30'));
    ($this->jadwalPada)('2026-11-25');

    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertSee('js/lokasi-absen.js', false)
        ->assertSee('data-absen', false);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertDontSee('<script', false);
});

test('jadwal yang sudah diabsen terkunci dan hari lampau tanpa absen hanya bisa dicatat izin sakit cuti', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu
    $sudahAbsen = ($this->jadwalPada)(today()->subDays(2)->toDateString());
    Kehadiran::query()->create(['penjadwalan_pengguna_id' => $sudahAbsen->id, 'waktu_masuk' => today()->subDays(2)->setTime(8, 0)]);
    $tanpaKeterangan = ($this->jadwalPada)(today()->subDay()->toDateString());

    $this->actingAs($this->admin)
        ->put(route('penjadwalan.update', $sudahAbsen), ['status_id' => $this->status['Izin']->id, 'catatan' => 'ubah'])
        ->assertSessionHasErrors('penjadwalan');
    $this->actingAs($this->admin)->get(route('penjadwalan.edit', $sudahAbsen))->assertRedirect(route('penjadwalan.index'));
    $this->actingAs($this->admin)->delete(route('penjadwalan.destroy', $sudahAbsen))->assertSessionHasErrors('penjadwalan');

    $this->actingAs($this->admin)
        ->put(route('penjadwalan.update', $tanpaKeterangan), ['status_id' => $this->status['Hadir (di kantor)']->id, 'catatan' => 'dianggap hadir'])
        ->assertSessionHasErrors('status_id');
    $this->actingAs($this->admin)->delete(route('penjadwalan.destroy', $tanpaKeterangan))->assertSessionHasErrors('penjadwalan');

    $this->actingAs($this->admin)->get(route('penjadwalan.edit', $tanpaKeterangan))->assertOk()->assertSee('Catat Ketidakhadiran');
    $this->actingAs($this->admin)
        ->put(route('penjadwalan.update', $tanpaKeterangan), ['status_id' => $this->status['Sakit']->id, 'catatan' => 'Surat dokter 12/11'])
        ->assertSessionHasNoErrors();

    expect($sudahAbsen->fresh()->status_id)->toBe($this->status['Hadir (di kantor)']->id)
        ->and($tanpaKeterangan->fresh()->status_id)->toBe($this->status['Sakit']->id);

    // Jadwal baru tidak boleh dibuat untuk tanggal lampau.
    $this->actingAs($this->admin)
        ->post(route('penjadwalan.store'), [
            'pengguna_id' => [$this->karyawan->id],
            'jadwal_id' => $this->jadwal->id,
            'status_id' => $this->status['Hadir (di kantor)']->id,
            'tanggal' => today()->subDays(3)->toDateString(),
        ])
        ->assertSessionHasErrors('tanggal');
});

test('admin tidak dapat membuat atau mengelola akun admin dan statistik karyawan konsisten', function (): void {
    $idAdmin = Jabatan::query()->where('nama', 'admin')->value('id');

    $this->actingAs($this->admin)
        ->post(route('pengguna.store'), [
            'nama' => 'Calon Admin',
            'email' => 'calon@hadira.id',
            'telepon' => '081200001111',
            'jabatan_id' => $idAdmin,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'aktif' => '1',
        ])
        ->assertRedirect(route('pengguna.index'));

    expect(Pengguna::query()->where('email', 'calon@hadira.id')->sole()->adalahAdmin())->toBeFalse();

    $adminLain = Pengguna::factory()->admin()->create();
    $this->actingAs($this->admin)->get(route('pengguna.edit', $adminLain))->assertNotFound();
    $this->actingAs($this->admin)->delete(route('pengguna.destroy', $adminLain))->assertNotFound();

    $this->actingAs($this->admin)
        ->put(route('pengguna.update', $this->karyawan), [
            'nama' => $this->karyawan->nama,
            'email' => $this->karyawan->email,
            'telepon' => '081200002222',
            'jabatan_id' => $idAdmin,
            'aktif' => '1',
        ])
        ->assertRedirect(route('pengguna.index'));

    expect($this->karyawan->fresh()->adalahAdmin())->toBeFalse();

    $totalDiKelola = null;
    $this->actingAs($this->admin)
        ->get(route('pengguna.index'))
        ->assertViewHas('statistik', function (array $statistik) use (&$totalDiKelola): bool {
            $totalDiKelola = $statistik['total'];

            return true;
        });

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertViewHas('ringkasan', fn (array $ringkasan): bool => $ringkasan['total_karyawan'] === $totalDiKelola);
});

test('halaman masuk menampilkan dan mengisi akun demo sesuai tab peran', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('value="ayu.lestari@hadira.id"', false)
        ->assertSee('Akun demo')
        ->assertDontSee('<script', false);

    $this->get(route('login', ['peran' => 'admin']))
        ->assertOk()
        ->assertSee('value="admin@hadira.id"', false);
});

test('admin tidak dapat mengajukan izin dan cuti tidak dapat dicatat lewat penjadwalan', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu

    $this->actingAs($this->admin)
        ->post(route('kehadiran.izin'), ['jenis' => 'Cuti', 'tanggal_mulai' => '2026-11-26', 'alasan' => 'Liburan'])
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->post(route('penjadwalan.store'), [
            'pengguna_id' => [$this->karyawan->id],
            'jadwal_id' => $this->jadwal->id,
            'status_id' => $this->status['Cuti']->id,
            'tanggal' => '2026-11-26',
        ])
        ->assertSessionHasErrors('status_id');

    // Pengajuan yang hanya berisi akhir pekan ditolak, akhir pekan tidak memotong jatah cuti.
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Cuti', 'tanggal_mulai' => '2026-11-28', 'tanggal_selesai' => '2026-11-29', 'alasan' => 'Akhir pekan'])
        ->assertSessionHasErrors('tanggal_mulai');

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Cuti', 'tanggal_mulai' => '2026-11-27', 'tanggal_selesai' => '2026-11-30', 'alasan' => 'Pulang kampung'])
        ->assertSessionHasNoErrors();

    expect(PengajuanIzin::query()->sole()->jumlah_hari)->toBe(2);
});
