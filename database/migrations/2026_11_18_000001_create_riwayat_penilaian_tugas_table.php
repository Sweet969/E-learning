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
        Schema::create('riwayat_penilaian_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumpulan_tugas_id')
                ->constrained('pengumpulan_tugas')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->foreignId('actor_id')
                ->constrained('users')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->enum('actor_role_at_action', ['guru', 'admin']);
            $table->string('actor_name_snapshot', 100);
            $table->decimal('nilai_sebelum', 5, 2)->nullable();
            $table->decimal('nilai_sesudah', 5, 2);
            $table->text('catatan_sebelum')->nullable();
            $table->text('catatan_sesudah')->nullable();
            $table->string('alasan_koreksi', 255)->nullable();
            $table->unsignedInteger('revisi_ke');
            $table->enum('jenis_operasi', ['guru_grading', 'admin_correction']);
            $table->enum('tipe_aksi', ['penilaian_awal', 'revisi_guru', 'koreksi_admin']);
            $table->char('idempotency_key', 36);
            $table->char('payload_hash', 64);
            $table->dateTime('waktu_efektif');
            $table->timestamp('created_at')->useCurrent();

            // Constraints & Indexes
            $table->unique(['pengumpulan_tugas_id', 'revisi_ke'], 'uk_rpt_target_revisi');
            $table->unique('idempotency_key', 'uk_rpt_idempotency');
            $table->index(['pengumpulan_tugas_id', 'created_at'], 'idx_rpt_timeline');
            $table->index(['actor_id', 'created_at'], 'idx_rpt_actor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_penilaian_tugas');
    }
};
