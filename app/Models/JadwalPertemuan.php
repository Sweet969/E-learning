<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class JadwalPertemuan extends Model
{
    protected $table = 'jadwal_pertemuan';

    // Status Konfirmasi Pertemuan
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DIKONFIRMASI = 'dikonfirmasi';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'pengajaran_id',
        'pola_jadwal_id',
        'pertemuan_ke',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'topik',
        'is_generated',
        'status_konfirmasi',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'is_generated' => 'boolean',
    ];

    protected $attributes = [
        'status_konfirmasi' => self::STATUS_DIKONFIRMASI,
    ];

    // ===================== SCOPES =====================

    public function scopeDraft($query)
    {
        return $query->where('status_konfirmasi', self::STATUS_DRAFT);
    }

    public function scopeDikonfirmasi($query)
    {
        return $query->where('status_konfirmasi', self::STATUS_DIKONFIRMASI);
    }

    public function scopeDibatalkan($query)
    {
        return $query->where('status_konfirmasi', self::STATUS_DIBATALKAN);
    }

    // ===================== ACCESSORS & HELPERS =====================

    public function isDraft(): bool
    {
        return $this->status_konfirmasi === self::STATUS_DRAFT;
    }

    public function isDikonfirmasi(): bool
    {
        return $this->status_konfirmasi === self::STATUS_DIKONFIRMASI;
    }

    public function isDibatalkan(): bool
    {
        return $this->status_konfirmasi === self::STATUS_DIBATALKAN;
    }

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
        $now = now();

        $start = Carbon::parse(
            $this->tanggal->format('Y-m-d') . ' ' . $this->jam_mulai
        );

        $end = Carbon::parse(
            $this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai
        );

        if ($now->gte($end)) {
            return 'selesai';
        }

        if ($now->gte($start)) {
            return 'berlangsung';
        }

        return 'terjadwal';
    }

    // ===================== RELASI =====================

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function polaJadwal()
    {
        return $this->belongsTo(PolaJadwal::class);
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class);
    }
}
