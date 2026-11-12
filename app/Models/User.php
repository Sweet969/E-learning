<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'nip_nis',
        'password',
        'role',
        'avatar',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ===================== SCOPES =====================

    public function scopeAdmin($query)
    {
        return $query->where('role', 'admin');
    }

    public function scopeGuru($query)
    {
        return $query->where('role', 'guru');
    }

    public function scopeSiswa($query)
    {
        return $query->where('role', 'siswa');
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    // ===================== HELPERS =====================

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    /**
     * URL Avatar Pengguna (Dormant / Belum digunakan oleh antarmuka aplikasi).
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        return asset('images/default-avatar.png');
    }

    // ===================== RELASI =====================

    // Admin/Guru: kelas yang diwali
    public function kelasWali()
    {
        return $this->hasOne(Kelas::class, 'wali_kelas_id');
    }

    // Guru: pengajaran yang diampu
    public function pengajaran()
    {
        return $this->hasMany(Pengajaran::class, 'guru_id');
    }

    // Siswa: penempatan kelas per tahun ajaran
    public function siswaKelas()
    {
        return $this->hasMany(SiswaKelas::class, 'siswa_id');
    }

    // Siswa: kelas aktif saat ini
    public function kelasAktif()
    {
        return $this->hasOneThrough(
            Kelas::class,
            SiswaKelas::class,
            'siswa_id',
            'id',
            'id',
            'kelas_id'
        )->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true));
    }

    // Semua notifikasi user
    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function notifikasiTidakDibaca()
    {
        return $this->hasMany(Notifikasi::class)->where('is_read', false);
    }
}
