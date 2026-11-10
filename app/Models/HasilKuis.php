<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HasilKuis extends Model
{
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
}
