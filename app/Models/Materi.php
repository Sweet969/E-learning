<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Materi extends Model
{
    protected $table = 'materi';

    protected $fillable = [
        'pengajaran_id',
        'jadwal_pertemuan_id',
        'judul',
        'deskripsi',
        'file_path',
        'original_filename',
        'urutan',
        'is_published',
    ];

    protected $casts = [
        'urutan'       => 'integer',
        'is_published' => 'boolean',
    ];

    // ===================== RELASI =====================

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function jadwalPertemuan()
    {
        return $this->belongsTo(JadwalPertemuan::class, 'jadwal_pertemuan_id');
    }

    // ===================== HELPERS =====================

    public function getFileUrlAttribute(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        $user = auth()->user();
        if ($user && $user->isGuru()) {
            return route('guru.materi.download', $this);
        }
        if ($user && $user->isSiswa()) {
            return route('siswa.materi.download', $this);
        }

        return null;
    }

    public function getFileNameAttribute(): ?string
    {
        if (!empty($this->original_filename)) {
            return $this->original_filename;
        }

        return $this->file_path ? basename($this->file_path) : null;
    }

    public function getFileExtensionAttribute(): string
    {
        $name = $this->original_filename ?: $this->file_path;
        if (!$name) {
            return '';
        }
        return strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }

    public function getFileIconAttribute(): string
    {
        $ext = $this->file_extension;
        return match ($ext) {
            'pdf' => 'bi-file-earmark-pdf text-danger',
            'doc', 'docx' => 'bi-file-earmark-word text-primary',
            'xls', 'xlsx' => 'bi-file-earmark-excel text-success',
            'ppt', 'pptx' => 'bi-file-earmark-ppt text-warning',
            'zip', 'rar' => 'bi-file-earmark-zip text-secondary',
            'jpg', 'jpeg', 'png', 'webp' => 'bi-file-earmark-image text-info',
            'txt' => 'bi-file-earmark-text text-dark',
            default => 'bi-file-earmark text-muted',
        };
    }
}
