<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    protected $table = 'nilai';

    protected $fillable = [
        'pengajaran_id',
        'siswa_id',
        'jenis',
        'nilai',
        'keterangan',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
    ];

    public function pengajaran() { return $this->belongsTo(Pengajaran::class); }
    public function siswa()      { return $this->belongsTo(User::class, 'siswa_id'); }
}
