<?php

namespace App\Services;

use Carbon\Carbon;

class GreetingService
{
    /**
     * Balikin sapaan sesuai jam sekarang di zona waktu Jakarta.
     * 04:00 - 10:59  => Selamat Pagi
     * 11:00 - 14:59  => Selamat Siang
     * 15:00 - 17:59  => Selamat Sore
     * 18:00 - 03:59  => Selamat Malam
     */
    public static function sapaan(): string
    {
        $jam = Carbon::now('Asia/Jakarta')->hour;

        return match (true) {
            $jam >= 4 && $jam < 11 => 'Selamat Pagi',
            $jam >= 11 && $jam < 15 => 'Selamat Siang',
            $jam >= 15 && $jam < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
    }
}
