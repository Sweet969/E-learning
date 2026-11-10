<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPertemuan extends Model
{
    protected $table = 'jadwal_pertemuan';

    protected $fillable = [
        'pengajaran_id',
        'pertemuan_ke',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'topik',
        'is_generated',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'is_generated' => 'boolean',
    ];

    // ===================== HELPERS =====================

    /**
     * Cek apakah absensi masih bisa diisi/diedit (belum lewat jam_selesai).
     */
    public function isAbsensiTerbuka(): bool
    {
        $sekarang = now();
        $selesai  = \Carbon\Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai);
        return $sekarang->lessThanOrEqualTo($selesai);
    }

    // ===================== RELASI =====================

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class);
    }
}
