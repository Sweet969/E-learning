<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoPembelajaran extends Model
{
    protected $table = 'video_pembelajaran';

    protected $fillable = [
        'pengajaran_id',
        'judul',
        'deskripsi',
        'url_video',
        'urutan',
    ];

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    /**
     * Konversi URL YouTube biasa ke format embed.
     */
    public function getEmbedUrlAttribute(): string
    {
        $url = $this->url_video;
        if (preg_match('/youtube\.com\/watch\?v=([^&]+)/', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
        if (preg_match('/youtu\.be\/([^?]+)/', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
        return $url;
    }
}
