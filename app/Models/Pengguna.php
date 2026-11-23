<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\PenggunaFactory> */
    use HasFactory;

    protected $fillable = ['nama', 'email', 'telepon', 'password', 'aktif', 'jabatan_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'password' => 'hashed', // otomatis di-hash saat di-set
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function penjadwalan(): HasMany
    {
        return $this->hasMany(PenjadwalanPengguna::class);
    }

    /** Admin & manager masuk ke area admin. */
    public function isAdmin(): bool
    {
        return in_array($this->jabatan?->nama, ['admin', 'manager'], true);
    }

    /** ID karyawan untuk tampilan, mis. EMP024 (belum ada kolom khusus di DB). */
    public function getKodeAttribute(): string
    {
        return 'EMP'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function getInisialAttribute(): string
    {
        return collect(explode(' ', trim($this->nama)))
            ->filter()->take(2)
            ->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))
            ->implode('');
    }
}
