<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HasilKuis extends Model
{
    protected $table = 'hasil_kuis';

    protected $fillable = [
        'kuis_id',
        'siswa_id',
        'nilai',
        'mulai_at',
        'selesai_at',
    ];

    protected $casts = [
        'mulai_at'   => 'datetime',
        'selesai_at' => 'datetime',
    ];

    public function kuis()  { return $this->belongsTo(Kuis::class); }
    public function siswa() { return $this->belongsTo(User::class, 'siswa_id'); }
}
