<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    use SoftDeletes;

    protected $table = 'kelas';

    protected $fillable = [
        'tahun_ajaran_id',
        'wali_kelas_id',
        'jenjang',
        'tingkat',
        'nama',
    ];

    // ===================== HELPERS =====================

    public function getNamaLengkapAttribute(): string
    {
        return $this->jenjang . ' ' . $this->tingkat . ' ' . $this->nama;
    }

    // ===================== RELASI =====================

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function waliKelas()
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }

    public function siswaKelas()
    {
        return $this->hasMany(SiswaKelas::class);
    }

    public function siswa()
    {
        return $this->hasManyThrough(User::class, SiswaKelas::class, 'kelas_id', 'id', 'id', 'siswa_id');
    }

    public function pengajaran()
    {
        return $this->hasMany(Pengajaran::class);
    }
}
