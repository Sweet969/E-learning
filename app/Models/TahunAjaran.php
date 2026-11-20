<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TahunAjaran extends Model
{
    use SoftDeletes;

    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'nama',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'is_aktif'        => 'boolean',
    ];

    // ===================== SCOPES =====================

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    // ===================== HELPERS =====================

    public function getNamaLengkapAttribute(): string
    {
        return $this->nama . ' - ' . ucfirst($this->semester);
    }

    public function hasTransaksi(): bool
    {
        return $this->kelas()->exists() ||
               $this->pengajaran()->exists() ||
               $this->siswaKelas()->exists() ||
               $this->mataPelajaran()->exists();
    }

    // ===================== RELASI =====================

    public function mataPelajaran()
    {
        return $this->hasMany(MataPelajaran::class);
    }

    public function kelas()
    {
        return $this->hasMany(Kelas::class);
    }

    public function pengajaran()
    {
        return $this->hasMany(Pengajaran::class);
    }

    public function siswaKelas()
    {
        return $this->hasMany(SiswaKelas::class);
    }
}
