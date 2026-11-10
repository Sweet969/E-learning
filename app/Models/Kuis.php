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
        'judul',
        'deskripsi',
        'durasi_menit',
        'waktu_mulai',
        'waktu_selesai',
    ];

    protected $casts = [
        'waktu_mulai'   => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function isAktif(): bool
    {
        $now = now();
        return $this->waktu_mulai <= $now && $now <= $this->waktu_selesai;
    }

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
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
