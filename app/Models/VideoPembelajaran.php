<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoPembelajaran extends Model
{
    protected $table = 'video_pembelajaran';

    protected $fillable = [
        'pengajaran_id',
        'jadwal_pertemuan_id',
        'judul',
        'deskripsi',
        'url_video',
        'urutan',
        'is_published',
    ];

    protected $casts = [
        'urutan'       => 'integer',
        'is_published' => 'boolean',
    ];

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function jadwalPertemuan()
    {
        return $this->belongsTo(JadwalPertemuan::class, 'jadwal_pertemuan_id');
    }

    /**
     * Dapatkan ID video YouTube jika URL berasal dari YouTube.
     */
    public function getYoutubeIdAttribute(): ?string
    {
        $url = $this->url_video;

        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|shorts)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i', $url, $match)) {
            return $match[1];
        }

        return null;
    }

    /**
     * Konversi URL YouTube biasa ke format embed.
     */
    public function getEmbedUrlAttribute(): string
    {
        $id = $this->youtube_id;
        if ($id) {
            return 'https://www.youtube.com/embed/' . $id;
        }

        return $this->url_video;
    }

    /**
     * Dapatkan URL thumbnail YouTube jika tersedia.
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        $id = $this->youtube_id;
        if ($id) {
            return 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
        }

        return null;
    }
}
