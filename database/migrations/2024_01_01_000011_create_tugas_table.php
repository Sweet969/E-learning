<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajaran_id')->constrained('pengajaran')->cascadeOnDelete();
            $table->string('judul', 200);
            $table->text('deskripsi');
            $table->string('file_soal', 255)->nullable();
            $table->enum('tipe_pengumpulan', ['file', 'teks', 'link_youtube']);
            $table->dateTime('batas_pengumpulan');
            $table->boolean('is_nilai_published')->default(false)->comment('Nilai tampil ke siswa setelah semua dinilai dan guru publish');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};
