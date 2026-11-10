<?php

namespace App\Models;

use Carbon\Carbon;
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

    // ===================== ACCESSORS & HELPERS =====================

    /**
     * Cek apakah absensi masih bisa diisi/diedit (belum lewat jam_selesai).
     */
    public function isAbsensiTerbuka(): bool
    {
        $sekarang = now();
        $selesai  = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai);
        return $sekarang->lessThanOrEqualTo($selesai);
    }

    /**
     * Status jadwal pertemuan berdasarkan waktu: 'terjadwal', 'berlangsung', 'selesai'.
     */
    public function getStatusAttribute(): string
    {
        $now   = now();
        $start = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_mulai);
        $end   = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai);

        if ($now->lt($start)) {
            return 'terjadwal';
        } elseif ($now->between($start, $end)) {
            return 'berlangsung';
        } else {
            return 'selesai';
        }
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
