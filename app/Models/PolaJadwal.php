<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolaJadwal extends Model
{
    protected $table = 'pola_jadwal';

    protected $fillable = [
        'pengajaran_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'tanggal_mulai',
        'tanggal_selesai',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }
}
