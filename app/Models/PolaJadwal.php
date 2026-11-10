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

    public function jadwalPertemuan()
    {
        return $this->hasMany(JadwalPertemuan::class);
    }

    public function getHariLabelAttribute(): string
    {
        return ucfirst($this->hari);
    }

    public function getJamFormatAttribute(): string
    {
        return substr($this->jam_mulai, 0, 5) . ' - ' . substr($this->jam_selesai, 0, 5);
    }
}
