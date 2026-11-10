<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('jadwal_pertemuan', function (Blueprint $table) {
            // 1. Relasi ke Pola Jadwal (nullable, nullOnDelete untuk preservasi riwayat)
            $table->foreignId('pola_jadwal_id')
                ->nullable()
                ->after('pengajaran_id')
                ->constrained('pola_jadwal')
                ->nullOnDelete();

            // 2. Status Konfirmasi Pertemuan: draft, dikonfirmasi, dibatalkan
            // Default 'dikonfirmasi' memastikan seluruh jadwal lama tetap valid
            $table->enum('status_konfirmasi', ['draft', 'dikonfirmasi', 'dibatalkan'])
                ->default('dikonfirmasi')
                ->after('is_generated');

            // 3. Unique Constraints & Index
            $table->unique(['pengajaran_id', 'pertemuan_ke'], 'jadwal_pengajaran_pertemuan_unique');
            $table->unique(['pengajaran_id', 'tanggal', 'jam_mulai'], 'jadwal_pengajaran_waktu_unique');
            $table->index(['pengajaran_id', 'status_konfirmasi'], 'jadwal_pengajaran_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jadwal_pertemuan', function (Blueprint $table) {
            $table->dropUnique('jadwal_pengajaran_pertemuan_unique');
            $table->dropUnique('jadwal_pengajaran_waktu_unique');
            $table->dropIndex('jadwal_pengajaran_status_index');
            $table->dropForeign(['pola_jadwal_id']);
            $table->dropColumn(['pola_jadwal_id', 'status_konfirmasi']);
        });
    }
};
