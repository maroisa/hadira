<?php

use App\Models\Jabatan;
use App\Models\Jadwal;
use App\Models\Kehadiran;
use App\Models\PengajuanIzin;
use App\Models\Pengguna;
use App\Models\PenjadwalanPengguna;
use App\Models\StatusJadwal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Jabatan::query()->create(['nama' => 'admin']);
    Jabatan::query()->create(['nama' => 'manager']);
    Jabatan::query()->create(['nama' => 'karyawan']);
});

test('tamu diarahkan ke halaman masuk saat mengakses rute terlindungi dan halaman masuk bebas dari ketergantungan script js', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('kehadiran.index'))->assertRedirect(route('login'));
    $this->get(route('pengguna.index'))->assertRedirect(route('login'));

    $respons = $this->get(route('login', ['peran' => 'admin']));

    $respons->assertOk()
        ->assertSee('Masuk sebagai Admin')
        ->assertDontSee('<script', false);
});

test('karyawan dan admin dapat masuk sesuai tab peran dan ditolak bila peran tidak sesuai atau nonaktif', function (): void {
    $karyawan = Pengguna::factory()->create([
        'email' => 'ayu@hadira.id',
        'password' => Hash::make('password123'),
    ]);
    $admin = Pengguna::factory()->admin()->create([
        'email' => 'admin@hadira.id',
        'password' => Hash::make('password123'),
    ]);
    $nonaktif = Pengguna::factory()->nonaktif()->create([
        'email' => 'nonaktif@hadira.id',
        'password' => Hash::make('password123'),
    ]);

    // Karyawan salah memilih tab admin
    $this->post(route('login.store'), [
        'email' => 'ayu@hadira.id',
        'password' => 'password123',
        'peran' => 'admin',
    ])->assertSessionHasErrors([
        'email' => 'Akun ini bukan akun admin. Pilih tab Karyawan.',
    ]);
    $this->assertGuest();

    // Akun nonaktif ditolak
    $this->post(route('login.store'), [
        'email' => 'nonaktif@hadira.id',
        'password' => 'password123',
        'peran' => 'karyawan',
    ])->assertSessionHasErrors([
        'email' => 'Akun Anda tidak aktif. Hubungi HR.',
    ]);
    $this->assertGuest();

    // Karyawan berhasil masuk
    $this->post(route('login.store'), [
        'email' => 'ayu@hadira.id',
        'password' => 'password123',
        'peran' => 'karyawan',
        'ingat' => '1',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($karyawan);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard.karyawan');

    // Keluar sesi menggunakan POST
    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();

    // Admin berhasil masuk dan melihat dashboard admin
    $this->post(route('login.store'), [
        'email' => 'admin@hadira.id',
        'password' => 'password123',
        'peran' => 'admin',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard.admin')
        ->assertSee('Kehadiran tim');
});

test('pengguna yang dinonaktifkan saat sesi berjalan otomatis dikeluarkan oleh middleware', function (): void {
    $karyawan = Pengguna::factory()->create(['aktif' => false]);

    $this->actingAs($karyawan)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('karyawan dapat absen masuk dan absen pulang melalui form server tanpa geolokasi javascript', function (): void {
    $this->travelTo(today()->setTime(9, 0));

    $karyawan = Pengguna::factory()->create();
    $karyawanLain = Pengguna::factory()->create();
    $jadwal = Jadwal::query()->create([
        'nama' => 'Jam Normal',
        'jam_masuk' => '08:00:00',
        'jam_pulang' => '17:00:00',
    ]);
    $status = StatusJadwal::query()->create(['nama' => 'Hadir (di kantor)']);

    $penjadwalan = PenjadwalanPengguna::query()->create([
        'pengguna_id' => $karyawan->id,
        'jadwal_id' => $jadwal->id,
        'status_id' => $status->id,
        'tanggal' => today()->toDateString(),
    ]);

    // Karyawan lain tidak boleh mengabsenkan jadwal milik orang lain
    $this->actingAs($karyawanLain)
        ->post(route('kehadiran.masuk', $penjadwalan))
        ->assertForbidden();

    // Absen masuk tanpa koordinat JS tetap berhasil
    $this->actingAs($karyawan)
        ->post(route('kehadiran.masuk', $penjadwalan))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    $kehadiran = Kehadiran::query()->where('penjadwalan_pengguna_id', $penjadwalan->id)->first();
    expect($kehadiran)->not->toBeNull()
        ->and($kehadiran->waktu_masuk)->not->toBeNull()
        ->and($kehadiran->waktu_keluar)->toBeNull();

    // Absen pulang
    $this->actingAs($karyawan)
        ->patch(route('kehadiran.keluar', $kehadiran))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    expect($kehadiran->fresh()->waktu_keluar)->not->toBeNull();
});

test('izin karyawan baru tercatat setelah disetujui admin, lalu dapat difilter dan diunduh csv', function (): void {
    $karyawan = Pengguna::factory()->create();
    $admin = Pengguna::factory()->admin()->create();
    Jadwal::query()->create([
        'nama' => 'Jam Normal',
        'jam_masuk' => '08:00:00',
        'jam_pulang' => '17:00:00',
    ]);

    $besok = today()->addWeekday()->toDateString();

    $this->actingAs($karyawan)
        ->post(route('kehadiran.izin'), [
            'tanggal_mulai' => $besok,
            'jenis' => 'Izin',
            'alasan' => 'Keperluan keluarga mendadak',
        ])
        ->assertRedirect(route('kehadiran.index', ['bulan' => today()->addWeekday()->format('Y-m')]))
        ->assertSessionHas('success');

    // Belum disetujui: belum ada catatan jadwal apa pun.
    expect(PenjadwalanPengguna::query()->where('pengguna_id', $karyawan->id)->exists())->toBeFalse();

    $pengajuan = PengajuanIzin::query()->where('pengguna_id', $karyawan->id)->sole();
    expect($pengajuan->status)->toBe(PengajuanIzin::MENUNGGU);

    $this->actingAs($admin)
        ->patch(route('pengajuan.setujui', $pengajuan))
        ->assertSessionHas('success');

    $tercatat = PenjadwalanPengguna::query()
        ->with('status')
        ->where('pengguna_id', $karyawan->id)
        ->whereDate('tanggal', $besok)
        ->first();

    expect($tercatat)->not->toBeNull()
        ->and($tercatat->status->nama)->toBe('Izin')
        ->and($tercatat->catatan)->toBe('Keperluan keluarga mendadak');

    $this->actingAs($karyawan)
        ->get(route('kehadiran.index', ['bulan' => today()->addWeekday()->format('Y-m'), 'status' => 'izin']))
        ->assertOk()
        ->assertSee('Keperluan keluarga mendadak');

    $this->actingAs($karyawan)
        ->get(route('kehadiran.unduh', ['bulan' => today()->addWeekday()->format('Y-m')]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

test('pengguna dapat memperbarui profil pribadi dan kata sandi', function (): void {
    $karyawan = Pengguna::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $this->actingAs($karyawan)
        ->get(route('profil.edit'))
        ->assertOk()
        ->assertSee($karyawan->email);

    $this->actingAs($karyawan)
        ->put(route('profil.update'), [
            'nama' => 'Ayu Lestari Baru',
            'telepon' => '081234560000',
            'tanggal_lahir' => '1998-05-15',
            'jenis_kelamin' => 'Perempuan',
            'alamat' => 'Jl. Melati Baru No. 9',
        ])
        ->assertRedirect(route('profil.edit'))
        ->assertSessionHas('success');

    expect($karyawan->fresh()->nama)->toBe('Ayu Lestari Baru')
        ->and($karyawan->fresh()->alamat)->toBe('Jl. Melati Baru No. 9');

    $this->actingAs($karyawan)
        ->put(route('profil.password'), [
            'current_password' => 'password123',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])
        ->assertRedirect(route('profil.edit'))
        ->assertSessionHas('success');

    expect(Hash::check('sandibaru123', $karyawan->fresh()->password))->toBeTrue();
});

test('otorisasi gate admin menolak karyawan biasa dan mengizinkan admin serta manager mengelola data', function (): void {
    $karyawan = Pengguna::factory()->create();
    $idManager = Jabatan::query()->where('nama', 'manager')->value('id');
    $manager = Pengguna::factory()->jabatan($idManager)->create();
    $admin = Pengguna::factory()->admin()->create();

    expect(Gate::forUser($karyawan)->allows('admin'))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('admin'))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('admin'))->toBeTrue();

    // Karyawan ditolak mengakses halaman admin
    $this->actingAs($karyawan)->get(route('pengguna.index'))->assertForbidden();

    // Admin dapat menambah, melihat detail, mengubah, mengekspor CSV, dan menghapus karyawan
    $idJabatanKaryawan = Jabatan::query()->where('nama', 'karyawan')->value('id');

    $this->actingAs($admin)
        ->post(route('pengguna.store'), [
            'nama' => 'Raka Pratama',
            'email' => 'raka@hadira.id',
            'telepon' => '081299998888',
            'departemen' => 'Teknologi',
            'posisi' => 'QA Engineer',
            'jabatan_id' => $idJabatanKaryawan,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'aktif' => '1',
        ])
        ->assertRedirect(route('pengguna.index'));

    $raka = Pengguna::query()->where('email', 'raka@hadira.id')->firstOrFail();
    expect($raka->departemen)->toBe('Teknologi')
        ->and($raka->posisi)->toBe('QA Engineer');

    $this->actingAs($admin)
        ->get(route('pengguna.show', $raka))
        ->assertOk()
        ->assertSee('Raka Pratama')
        ->assertSee('QA Engineer');

    $this->actingAs($admin)
        ->get(route('pengguna.ekspor'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $this->actingAs($admin)
        ->delete(route('pengguna.destroy', $raka))
        ->assertRedirect(route('pengguna.index'));

    $this->assertDatabaseMissing('penggunas', ['id' => $raka->id]);
});

test('admin dapat mengelola jadwal kerja dan menugaskan penjadwalan karyawan', function (): void {
    $admin = Pengguna::factory()->admin()->create();
    $karyawan = Pengguna::factory()->create();
    $status = StatusJadwal::query()->create(['nama' => 'Hadir (di kantor)']);

    $this->actingAs($admin)
        ->post(route('jadwal.store'), [
            'nama' => 'Shift Pagi',
            'jam_masuk' => '07:30',
            'jam_pulang' => '16:30',
        ])
        ->assertRedirect(route('jadwal.index'));

    $jadwal = Jadwal::query()->where('nama', 'Shift Pagi')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('penjadwalan.store'), [
            'pengguna_id' => [$karyawan->id],
            'jadwal_id' => $jadwal->id,
            'status_id' => $status->id,
            'tanggal' => today()->toDateString(),
            'tanggal_selesai' => today()->addDay()->toDateString(),
        ])
        ->assertRedirect(route('penjadwalan.index'));

    expect(PenjadwalanPengguna::query()->where('pengguna_id', $karyawan->id)->count())->toBe(2);

    $penjadwalan = PenjadwalanPengguna::query()->where('pengguna_id', $karyawan->id)->firstOrFail();

    // Pastikan seluruh halaman Blade ter-render penuh tanpa error maupun tag script
    foreach ([
        route('pengguna.index'),
        route('pengguna.index', ['hapus' => $karyawan->id]),
        route('pengguna.create'),
        route('pengguna.edit', $karyawan),
        route('kehadiran.index'),
        route('jadwal.index'),
        route('jadwal.create'),
        route('jadwal.edit', $jadwal),
        route('penjadwalan.index'),
        route('penjadwalan.create'),
        route('penjadwalan.edit', $penjadwalan),
    ] as $halamanAdmin) {
        $this->actingAs($admin)
            ->get($halamanAdmin)
            ->assertOk()
            ->assertDontSee('<script', false);
    }

    $this->actingAs($karyawan)
        ->get(route('penjadwalan.saya'))
        ->assertOk()
        ->assertSee('Shift Pagi');
});

test('proses masuk tetap berjalan normal saat menggunakan penyimpanan cache database untuk pembatasan laju', function (): void {
    config(['cache.default' => 'database']);

    $karyawan = Pengguna::factory()->create([
        'email' => 'cachetest@hadira.id',
        'password' => Hash::make('password123'),
    ]);

    $this->post(route('login.store'), [
        'email' => 'cachetest@hadira.id',
        'password' => 'password123',
        'peran' => 'karyawan',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($karyawan);
});
