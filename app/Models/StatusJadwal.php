<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusJadwal extends Model
{
    protected $fillable = ['nama'];

    /** Status yang berarti karyawan tidak masuk kerja. */
    public const TIDAK_MASUK = ['Izin', 'Sakit'];
}
