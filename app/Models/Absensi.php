<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensi';

    protected $fillable = [
        'jadwal_pertemuan_id',
        'siswa_id',
        'status',
        'keterangan',
    ];

    // ===================== KONSTANTA STATUS =====================

    const STATUS_HADIR = 'hadir';
    const STATUS_IZIN  = 'izin';
    const STATUS_SAKIT = 'sakit';
    const STATUS_ALPA  = 'alpa';

    public static function statusOptions(): array
    {
        return [
            self::STATUS_HADIR => 'Hadir',
            self::STATUS_IZIN  => 'Izin',
            self::STATUS_SAKIT => 'Sakit',
            self::STATUS_ALPA  => 'Alpa',
        ];
    }

    // ===================== RELASI =====================

    public function jadwalPertemuan()
    {
        return $this->belongsTo(JadwalPertemuan::class);
    }

    public function siswa()
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function riwayatKoreksi()
    {
        return $this->hasMany(RiwayatKoreksiAbsensi::class, 'absensi_id')->orderByDesc('id');
    }
}
