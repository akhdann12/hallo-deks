<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ekskuls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();

            $table->string('nama');            // OSIS, Pramuka, Futsal, dst
            $table->string('jabatan');         // Wakil Ketua, Anggota, Kapten Tim
            $table->unsignedSmallInteger('sejak_tahun');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->string('icon')->default('fa-solid fa-people-group'); // class font-awesome
            $table->string('warna')->default('blue'); // dipakai buat kelas tailwind icon

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekskuls');
    }
};