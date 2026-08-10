<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nama_lengkap',
        'kelas',
        'nip',
        'nik',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'status',
        'tanggal_bergabung',
        'foto',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_bergabung' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ekskuls(): HasMany
    {
        return $this->hasMany(Ekskul::class);
    }

    public function rapors(): HasMany
    {
        return $this->hasMany(Rapor::class);
    }

    /** Rapor semester berjalan (paling baru) buat kartu ringkas di profil */
    public function raporTerbaru()
    {
        return $this->rapors()->latest('id')->first();
    }

    /** Inisial buat avatar kalau foto belum ada, contoh "Muhammad Akhdan" -> "MA" */
    public function getInisialAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->nama_lengkap));
        $inisial = strtoupper(($parts[0][0] ?? '') . ($parts[1][0] ?? ''));
        return $inisial ?: 'S';
    }

    /**
     * Angkatan diambil dari tahun tanggal_bergabung (tahun masuk sekolah).
     * Dipakai buat filter leaderboard per angkatan di halaman TU.
     */
    public function getAngkatanAttribute(): ?int
    {
        return $this->tanggal_bergabung ? (int) $this->tanggal_bergabung->format('Y') : null;
    }
}
