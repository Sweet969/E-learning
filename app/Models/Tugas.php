<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tugas extends Model
{
    use SoftDeletes;

    protected $table = 'tugas';

    protected $fillable = [
        'pengajaran_id',
        'jadwal_pertemuan_id',
        'judul',
        'deskripsi',
        'file_soal',
        'file_soal_original_name',
        'tipe_pengumpulan',
        'batas_pengumpulan',
        'is_nilai_published',
    ];

    protected $casts = [
        'batas_pengumpulan'  => 'datetime',
        'is_nilai_published' => 'boolean',
    ];

    // ===================== SCOPES =====================

    public function scopeAktif($query)
    {
        return $query->where('batas_pengumpulan', '>=', now());
    }

    // ===================== HELPERS =====================

    public function isTerlambat(): bool
    {
        return now()->greaterThan($this->batas_pengumpulan);
    }

    public function allSubmissionsGraded(): bool
    {
        return $this->pengumpulan()
            ->whereNull('nilai')
            ->whereNotNull('submitted_at')
            ->doesntExist();
    }

    public function getFileSoalNameAttribute(): ?string
    {
        if (!empty($this->file_soal_original_name)) {
            return $this->file_soal_original_name;
        }

        return $this->file_soal ? basename($this->file_soal) : null;
    }

    public function getOriginalFilenameAttribute(): ?string
    {
        return $this->file_soal_name;
    }

    public function getFileSoalUrlAttribute(): ?string
    {
        if (!$this->file_soal) {
            return null;
        }

        $user = auth()->user();
        if ($user && $user->isGuru()) {
            return route('guru.tugas.download-soal', $this);
        }
        if ($user && $user->isSiswa()) {
            return route('siswa.tugas.download-soal', $this);
        }

        return null;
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

    public function pengumpulan()
    {
        return $this->hasMany(PengumpulanTugas::class);
    }
}
