<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kuis extends Model
{
    use SoftDeletes;

    public const JENIS_KUIS = 'kuis';
    public const JENIS_UTS = 'ujian_uts';
    public const JENIS_UAS = 'ujian_uas';

    private const TOKEN_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const TOKEN_LENGTH = 6;

    protected $table = 'kuis';

    protected $fillable = [
        'pengajaran_id',
        'jadwal_pertemuan_id',
        'jenis',
        'judul',
        'deskripsi',
        'durasi_menit',
        'max_percobaan',
        'waktu_mulai',
        'waktu_selesai',
        'is_nilai_published',
        'is_published',
        'token_akses',
        'acak_soal',
        'acak_opsi',
    ];

    protected $casts = [
        'durasi_menit'       => 'integer',
        'max_percobaan'      => 'integer',
        'waktu_mulai'        => 'datetime',
        'waktu_selesai'      => 'datetime',
        'is_nilai_published' => 'boolean',
        'is_published'       => 'boolean',
        'acak_soal'          => 'boolean',
        'acak_opsi'          => 'boolean',
    ];

    public function isUjianResmi(): bool
    {
        return in_array($this->jenis, [self::JENIS_UTS, self::JENIS_UAS], true);
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis) {
            self::JENIS_UTS => 'UTS',
            self::JENIS_UAS => 'UAS',
            default         => 'Kuis',
        };
    }

    public function hasStartedAttempts(): bool
    {
        return $this->hasilKuis()->exists();
    }

    public function canPublishUjian(): bool
    {
        return $this->soal()->count() > 0
            && (int) $this->durasi_menit > 0
            && $this->waktu_mulai !== null
            && $this->waktu_selesai !== null;
    }

    public static function generateRandomToken(): string
    {
        $alphabet = self::TOKEN_ALPHABET;
        $max = strlen($alphabet) - 1;
        $token = '';
        for ($i = 0; $i < self::TOKEN_LENGTH; $i++) {
            $token .= $alphabet[random_int(0, $max)];
        }

        return $token;
    }

    public function verifyToken(?string $input): bool
    {
        if (empty($this->token_akses)) {
            return true;
        }

        $expected = strtoupper(trim((string) $this->token_akses));
        $actual = strtoupper(trim((string) $input));

        return $actual !== '' && hash_equals($expected, $actual);
    }

    public function isNilaiPublished(): bool
    {
        return (bool) $this->is_nilai_published;
    }

    public function isAktif(): bool
    {
        $now = now();
        return $this->waktu_mulai <= $now && $now <= $this->waktu_selesai;
    }

    public function getJumlahPercobaanSiswa(int $siswaId): int
    {
        return $this->hasilKuis()->where('siswa_id', $siswaId)->count();
    }

    public function canAttempt(int $siswaId): bool
    {
        if ($this->isUjianResmi() && (!$this->is_published || $this->soal()->count() === 0)) {
            return false;
        }

        if (!$this->isAktif()) {
            return false;
        }
        return $this->getJumlahPercobaanSiswa($siswaId) < $this->max_percobaan;
    }

    // ===================== RELASI =====================

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function jadwalPertemuan()
    {
        return $this->belongsTo(JadwalPertemuan::class);
    }

    public function soal()
    {
        return $this->hasMany(SoalKuis::class)->orderBy('urutan');
    }

    public function hasilKuis()
    {
        return $this->hasMany(HasilKuis::class);
    }

    public function jawabanKuis()
    {
        return $this->hasMany(JawabanKuis::class);
    }
}
