<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoalKuis extends Model
{
    protected $table = 'soal_kuis';

    protected $fillable = [
        'kuis_id',
        'pertanyaan',
        'tipe',
        'urutan',
        'poin',
    ];

    public function kuis()
    {
        return $this->belongsTo(Kuis::class);
    }

    public function pilihanJawaban()
    {
        return $this->hasMany(PilihanJawaban::class, 'soal_id');
    }

    public function jawabanBenar()
    {
        return $this->hasOne(PilihanJawaban::class, 'soal_id')->where('is_benar', true);
    }

    public function isPilihanGanda(): bool
    {
        return $this->tipe === 'pilihan_ganda';
    }

    public function isIsian(): bool
    {
        return $this->tipe === 'isian';
    }
}
