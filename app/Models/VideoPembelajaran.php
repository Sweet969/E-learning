<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoPembelajaran extends Model
{
    public const MAX_UPLOAD_MB = 100;
    public const MAX_UPLOAD_KB = self::MAX_UPLOAD_MB * 1024;

    protected $table = 'video_pembelajaran';

    protected $fillable = [
        'pengajaran_id',
        'jadwal_pertemuan_id',
        'judul',
        'deskripsi',
        'url_video',
        'file_path',
        'original_filename',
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

    public function getSourceTypeAttribute(): string
    {
        return !empty($this->file_path) ? 'file' : 'link';
    }

    public static function extractYoutubeId(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $parts = parse_url(trim($url));
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if ($host === 'youtu.be') {
            $id = trim($path, '/');
            $id = explode('/', $id)[0] ?? '';
            return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
        }

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if ($path === '/watch' && !empty($parts['query'])) {
                parse_str($parts['query'], $query);
                $id = $query['v'] ?? '';
                return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
            }

            if (preg_match('#^/(?:shorts|embed)/([A-Za-z0-9_-]{11})(?:/|$)#', $path, $match)) {
                return $match[1];
            }
        }

        return null;
    }

    public static function extractVimeoId(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $parts = parse_url(trim($url));
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true)) {
            if (preg_match('#^/(\d+)(?:/|$)#', $path, $match)) {
                return $match[1];
            }
        }

        if ($host === 'player.vimeo.com') {
            if (preg_match('#^/video/(\d+)(?:/|$)#', $path, $match)) {
                return $match[1];
            }
        }

        return null;
    }

    public static function isAllowedVideoUrl(?string $url): bool
    {
        return self::extractYoutubeId($url) !== null || self::extractVimeoId($url) !== null;
    }

    public function getYoutubeIdAttribute(): ?string
    {
        return self::extractYoutubeId($this->url_video);
    }

    public function getVimeoIdAttribute(): ?string
    {
        return self::extractVimeoId($this->url_video);
    }

    /**
     * Hasilkan URL embed aman hanya dari ID YouTube/Vimeo yang tervalidasi.
     * Tidak pernah mengembalikan url_video mentah.
     */
    public function getEmbedUrlAttribute(): ?string
    {
        if ($this->source_type === 'file') {
            return null;
        }

        if ($ytId = $this->youtube_id) {
            return 'https://www.youtube.com/embed/' . $ytId;
        }

        if ($vimeoId = $this->vimeo_id) {
            return 'https://player.vimeo.com/video/' . $vimeoId;
        }

        return null;
    }

    /**
     * Dapatkan URL thumbnail YouTube jika tersedia.
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        if ($id = $this->youtube_id) {
            return 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
        }

        return null;
    }
}
