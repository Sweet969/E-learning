<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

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
        'urutan_soal_json',
        'urutan_opsi_json',
        'session_token',
    ];

    protected $hidden = [
        'session_token',
    ];

    protected $casts = [
        'percobaan_ke'     => 'integer',
        'nilai'            => 'decimal:2',
        'mulai_at'         => 'datetime',
        'selesai_at'       => 'datetime',
        'urutan_soal_json' => 'array',
        'urutan_opsi_json' => 'array',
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

    public function getSessionCookieName(): string
    {
        return 'kuis_session_' . $this->id;
    }

    public static function generateSessionToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hasMatchingSessionToken(?string $cookieToken): bool
    {
        if (empty($this->session_token) || !is_string($cookieToken) || $cookieToken === '') {
            return false;
        }

        return hash_equals($this->session_token, $cookieToken);
    }

    /**
     * Terapkan urutan soal & pilihan tersimpan pada koleksi SoalKuis (jika ada).
     * Untuk percobaan lama (urutan kosong), kembalikan urutan default tanpa error.
     */
    public function orderSoalAndPilihan(Collection $soalList): Collection
    {
        $soalOrder = is_array($this->urutan_soal_json) ? $this->urutan_soal_json : [];
        $opsiOrderMap = is_array($this->urutan_opsi_json) ? $this->urutan_opsi_json : [];

        if (!empty($soalOrder)) {
            $posMap = array_flip(array_map('intval', $soalOrder));
            $soalList = $soalList->sortBy(function ($soal) use ($posMap) {
                return $posMap[(int) $soal->id] ?? PHP_INT_MAX;
            })->values();
        }

        if (!empty($opsiOrderMap)) {
            foreach ($soalList as $soal) {
                $opsiOrder = $opsiOrderMap[$soal->id] ?? $opsiOrderMap[(string) $soal->id] ?? null;
                if (is_array($opsiOrder) && !empty($opsiOrder) && $soal->relationLoaded('pilihanJawaban')) {
                    $opsiPos = array_flip(array_map('intval', $opsiOrder));
                    $sortedOpsi = $soal->pilihanJawaban->sortBy(function ($p) use ($opsiPos) {
                        return $opsiPos[(int) $p->id] ?? PHP_INT_MAX;
                    })->values();
                    $soal->setRelation('pilihanJawaban', $sortedOpsi);
                }
            }
        }

        return $soalList;
    }
}
