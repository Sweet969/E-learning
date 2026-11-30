<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class JadwalPertemuan extends Model
{
    protected $table = 'jadwal_pertemuan';

    // Status Konfirmasi Pertemuan
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DIKONFIRMASI = 'dikonfirmasi';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'pengajaran_id',
        'pola_jadwal_id',
        'pertemuan_ke',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'topik',
        'is_generated',
        'status_konfirmasi',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'is_generated' => 'boolean',
    ];

    protected $attributes = [
        'status_konfirmasi' => self::STATUS_DIKONFIRMASI,
    ];

    // ===================== SCOPES =====================

    public function scopeDraft($query)
    {
        return $query->where('status_konfirmasi', self::STATUS_DRAFT);
    }

    public function scopeDikonfirmasi($query)
    {
        return $query->where('status_konfirmasi', self::STATUS_DIKONFIRMASI);
    }

    public function scopeDibatalkan($query)
    {
        return $query->where('status_konfirmasi', self::STATUS_DIBATALKAN);
    }

    // ===================== ACCESSORS & HELPERS =====================

    public function isDraft(): bool
    {
        return $this->status_konfirmasi === self::STATUS_DRAFT;
    }

    public function isDikonfirmasi(): bool
    {
        return $this->status_konfirmasi === self::STATUS_DIKONFIRMASI;
    }

    public function isDibatalkan(): bool
    {
        return $this->status_konfirmasi === self::STATUS_DIBATALKAN;
    }

    public function countBoundContent(): int
    {
        return Materi::where('jadwal_pertemuan_id', $this->id)->count()
            + VideoPembelajaran::where('jadwal_pertemuan_id', $this->id)->count()
            + Tugas::where('jadwal_pertemuan_id', $this->id)->count()
            + Kuis::where('jadwal_pertemuan_id', $this->id)->count();
    }

    public function detachBoundContent(): int
    {
        $moved = 0;
        $moved += Materi::where('jadwal_pertemuan_id', $this->id)->update(['jadwal_pertemuan_id' => null]);
        $moved += VideoPembelajaran::where('jadwal_pertemuan_id', $this->id)->update(['jadwal_pertemuan_id' => null]);
        $moved += Tugas::where('jadwal_pertemuan_id', $this->id)->update(['jadwal_pertemuan_id' => null]);
        $moved += Kuis::where('jadwal_pertemuan_id', $this->id)->update(['jadwal_pertemuan_id' => null]);

        return $moved;
    }

    /**
     * Dapatkan batas akhir toleransi pengisian/pengubahan absensi oleh guru.
     * Dihitung dari waktu selesai jadwal ditambah toleransi dinamis dari Pengaturan (default 12 jam WIB).
     */
    public function getBatasAbsensi(): Carbon
    {
        $toleransiJam = Pengaturan::getBatasEditAbsensiJam();
        $tanggalStr = $this->tanggal instanceof Carbon ? $this->tanggal->format('Y-m-d') : (string) $this->tanggal;
        $jamSelesaiStr = (string) $this->jam_selesai;

        $selesai = Carbon::parse($tanggalStr . ' ' . $jamSelesaiStr, 'Asia/Jakarta');
        return $selesai->addHours($toleransiJam);
    }

    /**
     * Cek apakah absensi masih bisa diisi/diedit (belum lewat batas toleransi absensi).
     */
    public function isAbsensiTerbuka(): bool
    {
        $sekarang = now('Asia/Jakarta');
        return $sekarang->lessThanOrEqualTo($this->getBatasAbsensi());
    }

    /**
     * Status jadwal pertemuan berdasarkan waktu: 'terjadwal', 'berlangsung', 'selesai'.
     */
    public function getStatusAttribute(): string
    {
        $now = now();

        $start = Carbon::parse(
            $this->tanggal->format('Y-m-d') . ' ' . $this->jam_mulai
        );

        $end = Carbon::parse(
            $this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai
        );

        if ($now->gte($end)) {
            return 'selesai';
        }

        if ($now->gte($start)) {
            return 'berlangsung';
        }

        return 'terjadwal';
    }

    // ===================== RELASI =====================

    public function pengajaran()
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function polaJadwal()
    {
        return $this->belongsTo(PolaJadwal::class);
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class);
    }

    public function riwayatKoreksiAbsensi()
    {
        return $this->hasMany(RiwayatKoreksiAbsensi::class, 'jadwal_pertemuan_id')->orderByDesc('id');
    }

    public function materi()
    {
        return $this->hasMany(Materi::class, 'jadwal_pertemuan_id')->orderBy('urutan');
    }

    public function videoPembelajaran()
    {
        return $this->hasMany(VideoPembelajaran::class, 'jadwal_pertemuan_id')->orderBy('urutan');
    }

    public function tugas()
    {
        return $this->hasMany(Tugas::class, 'jadwal_pertemuan_id')->orderBy('batas_pengumpulan');
    }

    public function kuis()
    {
        return $this->hasMany(Kuis::class, 'jadwal_pertemuan_id')->orderBy('waktu_mulai');
    }
}
