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
        Schema::create('riwayat_koreksi_absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('absensi_id')
                ->constrained('absensi')
                ->cascadeOnDelete();
            $table->foreignId('jadwal_pertemuan_id')
                ->constrained('jadwal_pertemuan')
                ->cascadeOnDelete();
            $table->foreignId('siswa_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('admin_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->enum('status_sebelum', ['hadir', 'izin', 'sakit', 'alpa']);
            $table->enum('status_sesudah', ['hadir', 'izin', 'sakit', 'alpa']);
            $table->text('alasan');
            $table->timestamp('created_at')->useCurrent();

            // Indeks penelusuran timeline audit log (append-only)
            $table->index(['absensi_id', 'created_at'], 'idx_rka_absensi_timeline');
            $table->index(['jadwal_pertemuan_id', 'created_at'], 'idx_rka_jadwal_timeline');
            $table->index(['siswa_id', 'created_at'], 'idx_rka_siswa_timeline');
            $table->index(['admin_id', 'created_at'], 'idx_rka_admin_timeline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_koreksi_absensi');
    }
};
