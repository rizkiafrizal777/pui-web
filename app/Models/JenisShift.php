<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class JenisShift extends Model
{
    use HasFactory;

    protected $table = 'jenis_shift';

    protected $fillable = [
        'nama_shift',
        'jam_mulai',
        'jam_selesai',
        'is_aktif',
        'keterangan',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    /**
     * Accessor format rentang jam (contoh: 07:00 – 15:00)
     */
    public function getRentangJamAttribute()
    {
        $mulai = $this->jam_mulai ? Carbon::parse($this->jam_mulai)->format('H:i') : '-';
        $selesai = $this->jam_selesai ? Carbon::parse($this->jam_selesai)->format('H:i') : '-';
        return "{$mulai} – {$selesai}";
    }
}

