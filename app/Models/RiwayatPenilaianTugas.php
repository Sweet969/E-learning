<?php

namespace App\Models;

use BadMethodCallException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPenilaianTugas extends Model
{
    use HasFactory;

    protected $table = 'riwayat_penilaian_tugas';

    /**
     * Tabel riwayat bersifat append-only tanpa kolom updated_at.
     */
    public $timestamps = false;

    protected $fillable = [
        'pengumpulan_tugas_id',
        'actor_id',
        'actor_role_at_action',
        'actor_name_snapshot',
        'nilai_sebelum',
        'nilai_sesudah',
        'catatan_sebelum',
        'catatan_sesudah',
        'alasan_koreksi',
        'revisi_ke',
        'jenis_operasi',
        'tipe_aksi',
        'idempotency_key',
        'payload_hash',
        'waktu_efektif',
        'created_at',
    ];

    protected $casts = [
        'nilai_sebelum' => 'decimal:2',
        'nilai_sesudah' => 'decimal:2',
        'revisi_ke' => 'integer',
        'waktu_efektif' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * Relasi ke pengumpulan tugas.
     */
    public function pengumpulanTugas(): BelongsTo
    {
        return $this->belongsTo(PengumpulanTugas::class, 'pengumpulan_tugas_id');
    }

    /**
     * Relasi ke aktor penilai (User), mendukung user yang telah di-soft-delete.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    /**
     * Perlindungan append-only: mencegah update data riwayat yang sudah ada di database.
     */
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new BadMethodCallException('Riwayat penilaian tugas bersifat append-only dan tidak boleh diubah.');
        }

        return parent::save($options);
    }

    /**
     * Perlindungan append-only: mencegah penghapusan baris riwayat audit.
     */
    public function delete(): ?bool
    {
        throw new BadMethodCallException('Riwayat penilaian tugas bersifat append-only dan tidak boleh dihapus.');
    }
}
