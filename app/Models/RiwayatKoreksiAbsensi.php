<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatKoreksiAbsensi extends Model
{
    protected $table = 'riwayat_koreksi_absensi';

    // Append-only audit log: hanya memiliki created_at
    public $timestamps = false;

    protected $fillable = [
        'absensi_id',
        'jadwal_pertemuan_id',
        'siswa_id',
        'admin_id',
        'status_sebelum',
        'status_sesudah',
        'alasan',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Record absensi yang dikoreksi.
     */
    public function absensi(): BelongsTo
    {
        return $this->belongsTo(Absensi::class, 'absensi_id');
    }

    /**
     * Jadwal pertemuan terkait.
     */
    public function jadwalPertemuan(): BelongsTo
    {
        return $this->belongsTo(JadwalPertemuan::class, 'jadwal_pertemuan_id');
    }

    /**
     * Siswa yang status absensinya dikoreksi.
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    /**
     * Administrator yang melakukan koreksi.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
