<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();

            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->string('tahun_ajaran', 20); // contoh: 2025/2026
            $table->decimal('rata_rata', 5, 2);
            $table->string('predikat', 5);      // A, B, C, dst
            $table->string('file_pdf')->nullable(); // link rapor lengkap kalau ada

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapors');
    }
};