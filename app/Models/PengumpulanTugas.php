<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengumpulanTugas extends Model
{
    protected $table = 'pengumpulan_tugas';

    protected $fillable = [
        'tugas_id',
        'siswa_id',
        'file_jawaban',
        'file_jawaban_original_name',
        'teks_jawaban',
        'link_youtube',
        'nilai',
        'catatan_guru',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    public function tugas()
    {
        return $this->belongsTo(Tugas::class)->withTrashed();
    }

    public function siswa()
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function riwayatPenilaian()
    {
        return $this->hasMany(RiwayatPenilaianTugas::class, 'pengumpulan_tugas_id')->orderBy('revisi_ke', 'asc');
    }

    public function latestRiwayat()
    {
        return $this->hasOne(RiwayatPenilaianTugas::class, 'pengumpulan_tugas_id')->latestOfMany('revisi_ke');
    }

    public function getFileJawabanNameAttribute(): ?string
    {
        if (!empty($this->file_jawaban_original_name)) {
            return $this->file_jawaban_original_name;
        }

        return $this->file_jawaban ? basename($this->file_jawaban) : null;
    }

    public function getOriginalFilenameAttribute(): ?string
    {
        return $this->file_jawaban_name;
    }

    public function sudahDikumpulkan(): bool
    {
        return $this->submitted_at !== null;
    }

    public function sudahDinilai(): bool
    {
        return $this->nilai !== null;
    }
}
