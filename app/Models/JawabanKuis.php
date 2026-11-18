<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JawabanKuis extends Model
{
    protected $table = 'jawaban_kuis';

    protected $fillable = [
        'hasil_kuis_id',
        'kuis_id',
        'siswa_id',
        'soal_id',
        'pilihan_id',
        'teks_jawaban',
        'is_benar',
        'poin_diperoleh',
    ];

    protected $casts = [
        'is_benar'       => 'boolean',
        'poin_diperoleh' => 'decimal:2',
    ];

    // ===================== RELASI =====================

    public function hasilKuis()
    {
        return $this->belongsTo(HasilKuis::class, 'hasil_kuis_id');
    }

    public function kuis()
    {
        return $this->belongsTo(Kuis::class)->withTrashed();
    }

    public function siswa()
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function soal()
    {
        return $this->belongsTo(SoalKuis::class, 'soal_id');
    }

    public function pilihan()
    {
        return $this->belongsTo(PilihanJawaban::class, 'pilihan_id');
    }

    public function riwayatPenilaian()
    {
        return $this->hasMany(RiwayatPenilaianKuisIsian::class, 'jawaban_kuis_id')->orderBy('revisi_ke', 'asc');
    }

    public function latestRiwayat()
    {
        return $this->hasOne(RiwayatPenilaianKuisIsian::class, 'jawaban_kuis_id')->latestOfMany('revisi_ke');
    }
}
