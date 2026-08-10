<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            // Foto selfie yang diambil pas absen masuk, buat bukti/audit.
            $table->string('foto_absen')->nullable()->after('metode');

            // Skor kecocokan wajah (0 - 1, makin kecil makin mirip / euclidean distance)
            // yang dihitung di browser lewat face-api.js pas absen wajah. Nullable karena
            // metode 'qr' ga ada verifikasi wajah.
            $table->decimal('skor_kecocokan', 4, 3)->nullable()->after('foto_absen');
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn(['foto_absen', 'skor_kecocokan']);
        });
    }
};
