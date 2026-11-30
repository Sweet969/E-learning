<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('video_pembelajaran', function (Blueprint $table) {
            $table->text('url_video')->nullable()->change();
            $table->string('file_path')->nullable()->after('url_video');
            $table->string('original_filename')->nullable()->after('file_path');
        });
    }

    public function down(): void
    {
        Schema::table('video_pembelajaran', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'original_filename']);
        });

        if (DB::table('video_pembelajaran')->whereNull('url_video')->doesntExist()) {
            Schema::table('video_pembelajaran', function (Blueprint $table) {
                $table->text('url_video')->nullable(false)->change();
            });
        }
    }
};
