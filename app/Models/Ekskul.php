<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ekskul extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_profile_id',
        'nama',
        'jabatan',
        'sejak_tahun',
        'status',
        'icon',
        'warna',
    ];

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }
}
