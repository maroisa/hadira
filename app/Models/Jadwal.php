<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jadwal extends Model
{
    protected $fillable = ['nama', 'jam_masuk', 'jam_pulang'];

    public function penjadwalan(): HasMany
    {
        return $this->hasMany(PenjadwalanPengguna::class);
    }
}
