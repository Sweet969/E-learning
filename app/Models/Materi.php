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

    public function getFileNameAttribute(): ?string
    {
        return $this->file_path ? basename($this->file_path) : null;
    }

    public function getFileExtensionAttribute(): string
    {
        if (!$this->file_path) {
            return '';
        }
        return strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));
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
