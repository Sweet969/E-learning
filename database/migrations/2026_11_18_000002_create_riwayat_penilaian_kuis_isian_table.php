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
        Schema::create('riwayat_penilaian_kuis_isian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jawaban_kuis_id')
                ->constrained('jawaban_kuis')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->foreignId('actor_id')
                ->constrained('users')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->enum('actor_role_at_action', ['guru', 'admin']);
            $table->string('actor_name_snapshot', 100);
            $table->decimal('poin_sebelum', 5, 2)->nullable();
            $table->decimal('poin_sesudah', 5, 2);
            $table->string('alasan_koreksi', 255)->nullable();
            $table->unsignedInteger('revisi_ke');
            $table->enum('jenis_operasi', ['guru_grading', 'admin_correction']);
            $table->enum('tipe_aksi', ['penilaian_awal', 'revisi_guru', 'koreksi_admin']);
            $table->char('idempotency_key', 36);
            $table->char('payload_hash', 64);
            $table->dateTime('waktu_efektif');
            $table->timestamp('created_at')->useCurrent();

            // Constraints & Indexes
            $table->unique(['jawaban_kuis_id', 'revisi_ke'], 'uk_rpk_target_revisi');
            $table->unique('idempotency_key', 'uk_rpk_idempotency');
            $table->index(['jawaban_kuis_id', 'created_at'], 'idx_rpk_timeline');
            $table->index(['actor_id', 'created_at'], 'idx_rpk_actor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_penilaian_kuis_isian');
    }
};
