<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kuis extends Model
{
    use SoftDeletes;

    protected $table = 'kuis';

    protected $fillable = [
        'pengajaran_id',
        'jadwal_pertemuan_id',
        'judul',
        'deskripsi',
        'durasi_menit',
        'max_percobaan',
        'waktu_mulai',
        'waktu_selesai',
        'is_nilai_published',
    ];

    protected $casts = [
        'durasi_menit'       => 'integer',
        'max_percobaan'      => 'integer',
        'waktu_mulai'        => 'datetime',
        'waktu_selesai'      => 'datetime',
        'is_nilai_published' => 'boolean',
    ];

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
