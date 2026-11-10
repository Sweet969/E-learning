<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Materi extends Model
{
    protected $table = 'materi';

    protected $fillable = [
        'pengajaran_id',
        'judul',
        'deskripsi',
        'file_path',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    // ===================== RELASI =====================

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    // ===================== HELPERS =====================

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? asset('storage/' . $this->file_path) : null;
    }
}
