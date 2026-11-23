<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kehadiran extends Model
{
    protected $fillable = [
        'penjadwalan_pengguna_id', 'catatan',
        'waktu_masuk', 'waktu_keluar', 'lokasi_masuk', 'lokasi_keluar',
    ];

    protected function casts(): array
    {
        return [
            'waktu_masuk' => 'datetime',
            'waktu_keluar' => 'datetime',
        ];
    }

    public function penjadwalan(): BelongsTo
    {
        return $this->belongsTo(PenjadwalanPengguna::class, 'penjadwalan_pengguna_id');
    }
}
