<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengajaran extends Model
{
    protected $table = 'pengajaran';

    protected $fillable = [
        'tahun_ajaran_id',
        'kelas_id',
        'guru_id',
        'mata_pelajaran_id',
    ];

    // ===================== RELASI =====================

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    public function jadwalPertemuan()
    {
        return $this->hasMany(JadwalPertemuan::class);
    }

    public function polaJadwal()
    {
        return $this->hasMany(PolaJadwal::class);
    }

    public function materi()
    {
        return $this->hasMany(Materi::class);
    }

    public function videoPembelajaran()
    {
        return $this->hasMany(VideoPembelajaran::class);
    }

    public function tugas()
    {
        return $this->hasMany(Tugas::class);
    }

    public function kuis()
    {
        return $this->hasMany(Kuis::class);
    }

    public function nilai()
    {
        return $this->hasMany(Nilai::class);
    }

    public function forumDiskusi()
    {
        return $this->hasMany(ForumDiskusi::class);
    }
}
