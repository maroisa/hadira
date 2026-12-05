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

    // Total hanya dihitung dari akun karyawan; akun admin tidak ikut
    expect($totalDiKelola)->toBe(Pengguna::query()->karyawan()->count());
});

test('halaman masuk mengisi akun demo karyawan dan menampilkan akun demo admin', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('value="ayu.lestari@hadira.id"', false)
        ->assertSee('Akun demo')
        ->assertSee('admin@hadira.id');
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

test('absen dari kartu hadir beranda mengecap stempel masuk lalu pulang', function (): void {
    config(['absensi.kantor_lat' => -7.5569, 'absensi.kantor_lng' => 110.7712, 'absensi.radius_meter' => 50]);
    $this->travelTo(Carbon::parse('2026-11-25 07:55')); // Rabu
    $hariIni = ($this->jadwalPada)('2026-11-25');
    $diKantor = ['latitude' => -7.5570, 'longitude' => 110.7712, 'akurasi' => 12];

    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Geser untuk masuk')
        ->assertSee('data-geser', false)
        ->assertSee(route('kehadiran.izin'), false);

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.masuk', $hariIni), $diKantor)
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('absen_tercatat', 'masuk');

    $this->actingAs($this->karyawan)
        ->withSession(['absen_tercatat' => 'masuk'])
        ->get(route('dashboard'))
        ->assertSee('cap cap-masuk jatuh', false)
        ->assertSee('Geser untuk pulang');

    $this->travelTo(Carbon::parse('2026-11-25 17:05'));
    $this->actingAs($this->karyawan)
        ->patch(route('kehadiran.keluar', $hariIni->fresh()->kehadiran), $diKantor)
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('absen_tercatat', 'keluar');

    // Tepat setelah absen pulang, stempel PULANG dicap dengan animasi
    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertSee('cap cap-pulang jatuh', false);

    // Saat beranda dibuka lagi, kedua stempel tetap tampil tanpa animasi
    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertSee('cap cap-masuk', false)
        ->assertSee('cap cap-pulang', false)
        ->assertDontSee('jatuh', false)
        ->assertSee('Absensi hari ini selesai');
});

test('izin yang diajukan dari balik kartu hadir kembali ke beranda', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu

    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['dari' => 'beranda', 'jenis' => 'Izin', 'tanggal_mulai' => '2026-11-26', 'alasan' => 'Urusan keluarga'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success')
        ->assertSessionHas('izin_terkirim', true);

    // Kartu langsung menghadap tiket izin dengan stempel "menunggu"
    $this->actingAs($this->karyawan)
        ->withSession(['izin_terkirim' => true])
        ->get(route('dashboard'))
        ->assertSee('id="tiket-balik" class="tiket-toggle sr-only" checked', false)
        ->assertSee('cap cap-izin cap-menunggu', false)
        ->assertSee('Urusan keluarga');

    // Dari halaman riwayat tetap kembali ke riwayat bulan terkait
    $this->actingAs($this->karyawan)
        ->post(route('kehadiran.izin'), ['jenis' => 'Izin', 'tanggal_mulai' => '2026-11-27', 'alasan' => 'Keperluan bank'])
        ->assertRedirect(route('kehadiran.index', ['bulan' => '2026-11']));

    expect(PengajuanIzin::query()->count())->toBe(2);
});

test('isian izin yang gagal di beranda membuka kartu di sisi izin', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00'));

    $this->actingAs($this->karyawan)
        ->from(route('dashboard'))
        ->post(route('kehadiran.izin'), ['dari' => 'beranda', 'jenis' => 'Izin', 'tanggal_mulai' => '2026-11-26'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('alasan');

    // Halaman beranda berikutnya membawa pesan galat: kartu sudah menghadap sisi izin
    $this->actingAs($this->karyawan)
        ->from(route('dashboard'))
        ->followingRedirects()
        ->post(route('kehadiran.izin'), ['dari' => 'beranda', 'jenis' => 'Izin', 'tanggal_mulai' => '2026-11-26'])
        ->assertSee('id="tiket-balik" class="tiket-toggle sr-only" checked', false)
        ->assertSee('Alasan pengajuan wajib diisi.');
});

test('beranda admin menampilkan pengajuan menunggu yang bisa langsung disetujui', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00'));
    $pengajuan = $this->karyawan->pengajuanIzin()->create([
        'jenis' => 'Cuti',
        'tanggal_mulai' => '2026-11-27',
        'tanggal_selesai' => '2026-11-27',
        'alasan' => 'Menghadiri wisuda adik',
        'status' => PengajuanIzin::MENUNGGU,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Kotak urusan')
        ->assertSee('Menghadiri wisuda adik')
        ->assertSee(route('pengajuan.setujui', $pengajuan), false)
        ->assertSee('Kehadiran tim')
        ->assertDontSee('<script', false);

    $this->actingAs($this->admin)
        ->from(route('dashboard'))
        ->patch(route('pengajuan.setujui', $pengajuan))
        ->assertRedirect(route('dashboard'));

    expect($pengajuan->fresh()->status)->toBe(PengajuanIzin::DISETUJUI);
});

test('tiket izin di beranda karyawan dicap sesuai keputusan admin', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00'));
    $buatPengajuan = fn (string $tanggal, string $alasan): PengajuanIzin => $this->karyawan->pengajuanIzin()->create([
        'jenis' => 'Izin',
        'tanggal_mulai' => $tanggal,
        'tanggal_selesai' => $tanggal,
        'alasan' => $alasan,
        'status' => PengajuanIzin::MENUNGGU,
    ]);

    $disetujui = $buatPengajuan('2026-11-26', 'Mengurus paspor');
    $this->actingAs($this->admin)->patch(route('pengajuan.setujui', $disetujui))->assertSessionHas('success');

    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertSee('cap cap-izin cap-disetujui', false)
        ->assertSee('DISETUJUI')
        ->assertSee('Pengajuanmu sudah disetujui');

    $ditolak = $buatPengajuan('2026-11-27', 'Acara kantor lain');
    $this->actingAs($this->admin)
        ->patch(route('pengajuan.tolak', $ditolak), ['catatan_admin' => 'Sedang tutup buku'])
        ->assertSessionHas('success');

    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertSee('cap cap-izin cap-ditolak', false)
        ->assertSee('DITOLAK')
        ->assertSee('Catatan admin: Sedang tutup buku');

    // Pengajuan yang masih menunggu didahulukan di tiket
    $buatPengajuan('2026-11-30', 'Antar orang tua berobat');
    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertSee('cap cap-izin cap-menunggu', false)
        ->assertSee('Antar orang tua berobat');

    // Keputusan lebih dari 7 hari lalu tidak lagi ditampilkan
    PengajuanIzin::query()->delete();
    $this->travelTo(Carbon::parse('2026-12-10 09:00'));
    $lama = $buatPengajuan('2026-12-11', 'Sudah lama');
    $lama->update(['status' => PengajuanIzin::DISETUJUI, 'diproses_pada' => now()->subDays(8)]);

    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertDontSee('cap-izin', false)
        ->assertSee('Nggak bisa masuk?');
});

test('jadwal saya hanya berisi hari mulai besok dengan rute kantor atau rumah, stempel izin, dan hari libur', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu
    $buat = fn (string $tanggal, string $status, string $catatan) => PenjadwalanPengguna::query()->create([
        'pengguna_id' => $this->karyawan->id,
        'jadwal_id' => $this->jadwal->id,
        'status_id' => $this->status[$status]->id,
        'tanggal' => $tanggal,
        'catatan' => $catatan,
    ]);

    $buat('2026-11-24', 'Hadir (di kantor)', 'Catatan kemarin');
    $buat('2026-11-25', 'Hadir (di kantor)', 'Catatan hari ini');
    $buat('2026-11-26', 'Hadir (di kantor)', 'Rapat vendor besok');
    $buat('2026-11-27', 'Hadir (dari rumah)', 'Kerja dari rumah');
    $buat('2026-11-30', 'Cuti', 'Cuti tahunan');
    $this->karyawan->pengajuanIzin()->create([
        'jenis' => 'Izin', 'tanggal_mulai' => '2026-12-02', 'tanggal_selesai' => '2026-12-02',
        'alasan' => 'Urus SIM', 'status' => PengajuanIzin::MENUNGGU,
    ]);

    $respons = $this->actingAs($this->karyawan)->get(route('penjadwalan.saya'));

    // Hanya satu hari yang terbuka saat halaman dimuat: shift berikutnya (besok)
    $isi = $respons->getContent();
    expect(preg_match_all('/name="jadwal-hari"\s+open/', $isi))->toBe(1)
        ->and(substr_count($isi, 'name="jadwal-hari"'))->toBeGreaterThan(1)
        ->and($isi)->toMatch('/id="hari-2026-11-26">\s*.*?<details class="hari" name="jadwal-hari"\s+open/s')
        ->and($isi)->toContain('kal-mini')
        // Kalender: tanggal shift berikutnya berupa tautan yang sedang dipilih; hari tanpa jadwal bukan tautan
        ->and($isi)->toMatch('/href="#hari-2026-11-26" data-tanggal="2026-11-26" class="[^"]*dipilih/')
        ->and($isi)->not->toContain('data-tanggal="2026-11-28"')
        ->and($isi)->toContain('js/jadwal-saya.js');

    $respons->assertOk()
        ->assertSee('Berikutnya, besok')
        ->assertSee('Absen dalam radius')
        ->assertSee('Kerja dari rumah')
        ->assertSee('chip-wfh', false)
        ->assertSee('hari kerja')
        ->assertSee('hari WFH')
        ->assertSee('stempel-mini cuti', false)
        ->assertSee('stempel-mini menunggu', false)
        ->assertSee(', libur', false)
        ->assertSee('Pekan depan')
        ->assertDontSee('Catatan hari ini')
        ->assertDontSee('Catatan kemarin')
        ->assertSee(route('dashboard', ['izin' => 'baru']), false);
});

test('riwayat karyawan dan rekap admin berhenti di hari ini, jadwal mendatang ada di penjadwalan', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00'));
    PenjadwalanPengguna::query()->create([
        'pengguna_id' => $this->karyawan->id, 'jadwal_id' => $this->jadwal->id,
        'status_id' => $this->status['Hadir (di kantor)']->id, 'tanggal' => '2026-11-24', 'catatan' => 'Sudah lewat',
    ]);
    PenjadwalanPengguna::query()->create([
        'pengguna_id' => $this->karyawan->id, 'jadwal_id' => $this->jadwal->id,
        'status_id' => $this->status['Hadir (di kantor)']->id, 'tanggal' => '2026-11-27', 'catatan' => 'Belum terjadi',
    ]);

    $this->actingAs($this->karyawan)
        ->get(route('kehadiran.index', ['bulan' => '2026-11']))
        ->assertOk()
        ->assertSee('Sudah lewat')
        ->assertDontSee('Belum terjadi')
        ->assertDontSee('name="alasan"', false)
        ->assertDontSee('value="terjadwal"', false)
        ->assertSee(route('dashboard', ['izin' => 'baru']), false);

    $this->actingAs($this->admin)
        ->get(route('kehadiran.index', ['bulan' => '2026-11']))
        ->assertOk()
        ->assertSee('Sudah lewat')
        ->assertDontSee('Belum terjadi');

    $this->actingAs($this->admin)
        ->get(route('penjadwalan.index'))
        ->assertOk()
        ->assertSee('27 Nov 2026');
});

test('penugasan rentang tanggal bisa melewati sabtu dan minggu', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu

    $this->actingAs($this->admin)
        ->post(route('penjadwalan.store'), [
            'pengguna_id' => [$this->karyawan->id],
            'jadwal_id' => $this->jadwal->id,
            'status_id' => $this->status['Hadir (di kantor)']->id,
            'tanggal' => '2026-11-27', // Jumat
            'tanggal_selesai' => '2026-11-30', // Senin
            'lewati_akhir_pekan' => '1',
        ])
        ->assertRedirect(route('penjadwalan.index'));

    $tanggal = PenjadwalanPengguna::query()
        ->where('pengguna_id', $this->karyawan->id)
        ->orderBy('tanggal')
        ->pluck('tanggal')
        ->map(fn ($t): string => $t->toDateString())
        ->all();

    expect($tanggal)->toBe(['2026-11-27', '2026-11-30']);
});

test('beranda karyawan memuat pita pekan ini dan bisa dibuka langsung di sisi tiket izin', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 09:00')); // Rabu
    ($this->jadwalPada)('2026-11-23');
    ($this->jadwalPada)('2026-11-26');

    $respons = $this->actingAs($this->karyawan)->get(route('dashboard', ['izin' => 1]));

    $respons->assertOk()
        ->assertSee('id="tiket-balik" class="tiket-toggle sr-only" checked', false)
        ->assertSee('pita-hari hari-ini', false)
        ->assertSee('Jadwal mendatang');
    expect(substr_count($respons->getContent(), 'class="pita-hari'))->toBe(7);

    $this->actingAs($this->karyawan)
        ->get(route('dashboard'))
        ->assertDontSee('id="tiket-balik" class="tiket-toggle sr-only" checked', false);
});

test('riwayat hanya menampilkan keterangan yang ditulis orang, bukan label lokasi bawaan', function (): void {
    $this->travelTo(Carbon::parse('2026-11-26 09:00'));
    $kantor = ($this->jadwalPada)('2026-11-24');
    $dariRumah = ($this->jadwalPada)('2026-11-25', 'Hadir (dari rumah)');

    Kehadiran::query()->create([
        'penjadwalan_pengguna_id' => $kantor->id,
        'waktu_masuk' => '2026-11-24 07:50',
        'waktu_keluar' => '2026-11-24 17:00',
        'catatan' => 'Kantor Pusat',
        'status_lokasi_masuk' => Kehadiran::LOKASI_VALID,
    ]);
    Kehadiran::query()->create([
        'penjadwalan_pengguna_id' => $dariRumah->id,
        'waktu_masuk' => '2026-11-25 07:50',
        'waktu_keluar' => '2026-11-25 17:00',
        'catatan' => 'Rapat klien lewat video',
        'status_lokasi_masuk' => Kehadiran::LOKASI_WFH,
    ]);

    expect($kantor->fresh()->load('status', 'kehadiran')->catatan_tambahan)->toBeNull()
        ->and($dariRumah->fresh()->load('status', 'kehadiran')->catatan_tambahan)->toBe('Rapat klien lewat video');

    $this->actingAs($this->karyawan)
        ->get(route('kehadiran.index', ['bulan' => '2026-11']))
        ->assertOk()
        ->assertSee('Rapat klien lewat video')
        ->assertSee('Di kantor')
        ->assertSee('Dari rumah')
        ->assertSee('badge-status badge-hadir', false);
});

test('titik notifikasi karyawan hilang setelah lonceng dibuka dan tidak muncul lagi untuk kabar yang sama', function (): void {
    PengajuanIzin::query()->create([
        'pengguna_id' => $this->karyawan->id,
        'jenis' => 'Cuti',
        'tanggal_mulai' => today()->addDays(3)->toDateString(),
        'tanggal_selesai' => today()->addDays(3)->toDateString(),
        'alasan' => 'Acara keluarga',
        'status' => PengajuanIzin::DISETUJUI,
        'diproses_oleh' => $this->admin->id,
        'diproses_pada' => now()->subHour(),
    ]);

    $this->actingAs($this->karyawan)
        ->get(route('profil.edit'))
        ->assertSee('Notifikasi (1 baru)')
        ->assertSee('js/notifikasi.js', false);

    $this->actingAs($this->karyawan)
        ->post(route('notifikasi.dibaca'))
        ->assertNoContent()
        ->assertCookie('notif_dilihat');

    $this->actingAs($this->karyawan)
        ->withCookie('notif_dilihat', (string) now()->timestamp)
        ->get(route('profil.edit'))
        ->assertSee('Notifikasi (0 baru)')
        ->assertSee('Cuti')
        ->assertDontSee('js/notifikasi.js', false);
});

test('tombol ajukan izin dari halaman lain langsung membuka isian pengajuan baru', function (): void {
    PengajuanIzin::query()->create([
        'pengguna_id' => $this->karyawan->id,
        'jenis' => 'Izin',
        'tanggal_mulai' => today()->toDateString(),
        'tanggal_selesai' => today()->toDateString(),
        'alasan' => 'Urusan bank',
        'status' => PengajuanIzin::DISETUJUI,
        'diproses_oleh' => $this->admin->id,
        'diproses_pada' => now()->subDay(),
    ]);

    $this->actingAs($this->karyawan)
        ->get(route('dashboard', ['izin' => 'baru']))
        ->assertOk()
        ->assertSee('id="tiket-balik" class="tiket-toggle sr-only" checked', false)
        ->assertSee('id="izin-baru" class="izin-baru-toggle sr-only" checked', false);
});
