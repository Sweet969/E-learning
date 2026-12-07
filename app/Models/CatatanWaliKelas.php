<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanWaliKelas extends Model
{
    protected $table = 'catatan_wali_kelas';

    protected $fillable = [
        'tahun_ajaran_id',
        'kelas_id',
        'siswa_id',
        'wali_kelas_id',
        'catatan',
    ];

    public function tahunAjaran() { return $this->belongsTo(TahunAjaran::class); }
    public function kelas()       { return $this->belongsTo(Kelas::class); }
    public function siswa()       { return $this->belongsTo(User::class, 'siswa_id'); }
    public function waliKelas()   { return $this->belongsTo(User::class, 'wali_kelas_id'); }
}
