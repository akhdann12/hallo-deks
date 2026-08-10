<?php

namespace App\Models;

// Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use Notifiable;
    // pakai trait bawaan project lo yang lain juga (HasFactory, dll) kalau sudah ada

    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // siswa | tu | kantin
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function isTu(): bool
    {
        return $this->role === 'tu';
    }

    public function isKantin(): bool
    {
        return $this->role === 'kantin';
    }

    public function routeSetelahLogin(): string
    {
        return match ($this->role) {
            'siswa' => route('siswa.home'),
            'tu' => route('tu.home'),
            'kantin' => '/kantin',
            default => '/',
        };
    }
}
