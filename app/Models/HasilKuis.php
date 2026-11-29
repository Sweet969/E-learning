<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class HasilKuis extends Model
{
    public const SUBMIT_GRACE_SECONDS = 15;

    protected $table = 'hasil_kuis';

    protected $fillable = [
        'kuis_id',
        'siswa_id',
        'percobaan_ke',
        'nilai',
        'mulai_at',
        'selesai_at',
    ];

    protected $casts = [
        'percobaan_ke' => 'integer',
        'nilai'        => 'decimal:2',
        'mulai_at'     => 'datetime',
        'selesai_at'   => 'datetime',
    ];

    // ===================== RELASI =====================

    public function kuis()
    {
        return $this->belongsTo(Kuis::class);
    }

    public function siswa()
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function jawaban()
    {
        return $this->hasMany(JawabanKuis::class, 'hasil_kuis_id');
    }

    /**
     * Batas waktu pengerjaan efektif: lebih awal antara (mulai_at + durasi_menit) dan waktu_selesai kuis.
     */
    public function getEffectiveDeadline(?Kuis $kuis = null): Carbon
    {
        $kuis = $kuis ?? $this->kuis;
        $byDuration = $this->mulai_at->copy()->addMinutes((int) $kuis->durasi_menit);

        if ($kuis->waktu_selesai && $kuis->waktu_selesai->lt($byDuration)) {
            return $kuis->waktu_selesai->copy();
        }

        return $byDuration;
    }

    /**
     * Batas akhir toleransi submit di server (+15 detik dari batas efektif).
     */
    public function getSubmitDeadline(?Kuis $kuis = null): Carbon
    {
        return $this->getEffectiveDeadline($kuis)->addSeconds(self::SUBMIT_GRACE_SECONDS);
    }
}
