<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'keterangan',
    ];

    /**
     * Ambil nilai pengaturan berdasarkan kunci dengan nilai default fallback.
     */
    public static function get(string $kunci, mixed $default = null): mixed
    {
        return rescue(function () use ($kunci, $default) {
            $setting = static::where('kunci', $kunci)->first();
            return $setting !== null ? $setting->nilai : $default;
        }, $default, false);
    }

    /**
     * Set atau perbarui nilai pengaturan berdasarkan kunci.
     */
    public static function set(string $kunci, mixed $nilai, ?string $keterangan = null): self
    {
        return static::updateOrCreate(
            ['kunci' => $kunci],
            array_filter([
                'nilai'      => (string) $nilai,
                'keterangan' => $keterangan,
            ], fn($v) => $v !== null)
        );
    }

    /**
     * Ambil batas waktu toleransi pengeditan absensi oleh guru dalam satuan jam.
     * Default: 12 jam sesuai spesifikasi R1.
     */
    public static function getBatasEditAbsensiJam(): int
    {
        $val = static::get('batas_edit_absensi_jam', 12);
        return is_numeric($val) ? max((int) $val, 0) : 12;
    }
}
