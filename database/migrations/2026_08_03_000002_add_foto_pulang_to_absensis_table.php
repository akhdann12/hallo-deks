<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            // Sama kaya foto_absen/skor_kecocokan, tapi buat absen pulang (checkout)
            // yang sekarang juga wajib verifikasi wajah lewat kamera.
            $table->string('foto_pulang')->nullable()->after('skor_kecocokan');
            $table->decimal('skor_kecocokan_pulang', 4, 3)->nullable()->after('foto_pulang');
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn(['foto_pulang', 'skor_kecocokan_pulang']);
        });
    }
};
