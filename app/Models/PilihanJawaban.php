<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PilihanJawaban extends Model
{
    protected $table = 'pilihan_jawaban';

    protected $fillable = [
        'soal_id',
        'teks',
        'is_benar',
    ];

    protected $casts = [
        'is_benar' => 'boolean',
    ];

    protected $hidden = [
        'is_benar',
    ];

    public function soal()
    {
        return $this->belongsTo(SoalKuis::class, 'soal_id');
    }
}
