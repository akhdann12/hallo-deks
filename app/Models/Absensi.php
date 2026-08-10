<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Absensi extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tanggal',
        'jam_masuk',
        'jam_pulang',
        'metode',
        'status',
        'foto_absen',
        'skor_kecocokan',
        'foto_pulang',
        'skor_kecocokan_pulang',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function hitungStreak(int $userId): int
    {
        $tanggalHadir = self::where('user_id', $userId)
            ->whereNotNull('jam_masuk')
            ->orderByDesc('tanggal')
            ->pluck('tanggal')
            ->map(fn ($t) => Carbon::parse($t)->toDateString())
            ->all();

        if (empty($tanggalHadir)) {
            return 0;
        }

        $hadirSet = array_flip($tanggalHadir);
        $cursor = Carbon::now('Asia/Jakarta')->startOfDay();

        // kalau hari ini belum absen, mulai hitung dari kemarin
        if (! isset($hadirSet[$cursor->toDateString()])) {
            $cursor->subDay();
        }

        $streak = 0;
        while (true) {
            if ($cursor->isWeekend()) {
                $cursor->subDay();
                continue;
            }
            if (isset($hadirSet[$cursor->toDateString()])) {
                $streak++;
                $cursor->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }
}
