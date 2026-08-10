<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(): View
    {
        // NOTE performa: ini hitung streak SEMUA siswa tiap halaman dibuka.
        // Oke buat siswa sedikit/testing, tapi kalau udah ratusan siswa
        // sebaiknya di-cache (Cache::remember, refresh tiap beberapa menit).
        $siswa = User::where('role', 'siswa')
            ->with('studentProfile')
            ->get()
            ->filter(fn ($u) => $u->studentProfile !== null)
            ->map(function ($user) {
                $profile = $user->studentProfile;

                return [
                    'user_id' => $user->id,
                    'nama' => $profile->nama_lengkap,
                    'kelas' => $profile->kelas,
                    'foto' => $profile->foto,
                    'inisial' => $profile->inisial,
                    'streak' => Absensi::hitungStreak($user->id),
                ];
            })
            ->sortByDesc('streak')
            ->values();

        $top3 = $siswa->take(3);
        $peringkat4sampai10 = $siswa->slice(3, 7)->values(); // rank 4 - 10

        $indexSaya = $siswa->search(fn ($s) => $s['user_id'] === Auth::id());

        return view('pages.siswa.leaderboard', [
            'top3' => $top3,
            'peringkat4sampai10' => $peringkat4sampai10,
            'peringkatSaya' => $indexSaya === false ? null : $indexSaya + 1,
            'streakSaya' => $indexSaya === false ? 0 : $siswa[$indexSaya]['streak'],
            'totalSiswa' => $siswa->count(),
        ]);
    }
}