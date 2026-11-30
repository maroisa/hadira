<?php

namespace App\Models;

use Database\Factories\PenggunaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Pengguna extends Authenticatable
{
    /** @use HasFactory<PenggunaFactory> */
    use HasFactory, Notifiable;

    protected $table = 'penggunas';

    protected $fillable = [
        'nama',
        'email',
        'telepon',
        'departemen',
        'posisi',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'password',
        'aktif',
        'jabatan_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'tanggal_lahir' => 'date',
            'password' => 'hashed',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function penjadwalan(): HasMany
    {
        return $this->hasMany(PenjadwalanPengguna::class, 'pengguna_id');
    }

    public function pengajuanIzin(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class, 'pengguna_id');
    }

    /**
     * Hanya akun berperan karyawan (bukan admin/manager).
     *
     * @param  Builder<Pengguna>  $query
     */
    public function scopeKaryawan(Builder $query): void
    {
        $query->whereHas('jabatan', fn (Builder $q) => $q->where('nama', 'karyawan'));
    }

    /**
     * Hari cuti yang sudah disetujui (tercatat sebagai status "Cuti" di jadwal) pada tahun tertentu.
     */
    public function cutiTerpakai(int $tahun): int
    {
        return $this->penjadwalan()
            ->whereYear('tanggal', $tahun)
            ->whereHas('status', fn (Builder $q) => $q->where('nama', 'Cuti'))
            ->count();
    }

    /**
     * Hari cuti yang masih menunggu persetujuan admin pada tahun tertentu.
     */
    public function cutiMenunggu(int $tahun): int
    {
        return (int) $this->pengajuanIzin()
            ->where('jenis', 'Cuti')
            ->where('status', PengajuanIzin::MENUNGGU)
            ->whereYear('tanggal_mulai', $tahun)
            ->get()
            ->sum(fn (PengajuanIzin $pengajuan): int => $pengajuan->jumlah_hari);
    }

    public function adalahAdmin(): bool
    {
        $this->loadMissing('jabatan');

        return in_array($this->jabatan?->nama, ['admin', 'manager'], true);
    }

    protected function inisial(): Attribute
    {
        return Attribute::get(function (): string {
            return Str::of((string) $this->nama)
                ->trim()
                ->explode(' ')
                ->filter()
                ->take(2)
                ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
                ->implode('');
        });
    }

    protected function kodeKaryawan(): Attribute
    {
        return Attribute::get(function (): string {
            $awalan = $this->adalahAdmin() ? 'ADM-' : 'KRY-';

            return $awalan.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
        });
    }

    protected function labelPosisi(): Attribute
    {
        return Attribute::get(function (): string {
            if (! empty($this->posisi)) {
                return $this->posisi;
            }

            $this->loadMissing('jabatan');

            return match ($this->jabatan?->nama) {
                'admin' => 'Administrator',
                'manager' => 'Manajer Operasional',
                default => 'Staf Karyawan',
            };
        });
    }

    protected function labelDepartemen(): Attribute
    {
        return Attribute::get(function (): string {
            if (! empty($this->departemen)) {
                return $this->departemen;
            }

            return $this->adalahAdmin() ? 'Sumber Daya Manusia' : 'Operasional';
        });
    }
}
