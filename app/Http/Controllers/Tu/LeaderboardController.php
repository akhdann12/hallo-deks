<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(Request $request): View
    {
        $semuaSiswa = User::where('role', 'siswa')
            ->with('studentProfile')
            ->get()
            ->filter(fn ($u) => $u->studentProfile !== null && $u->studentProfile->angkatan !== null);

        $daftarAngkatan = $semuaSiswa
            ->map(fn ($u) => $u->studentProfile->angkatan)
            ->unique()
            ->sortDesc()
            ->values();

        $angkatanTerpilih = (int) $request->query('angkatan', $daftarAngkatan->first());

        $siswa = $semuaSiswa
            ->filter(fn ($u) => $u->studentProfile->angkatan === $angkatanTerpilih)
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
        $peringkat4dst = $siswa->slice(3)->values();

        return view('pages.tu.leaderboard', [
            'daftarAngkatan' => $daftarAngkatan,
            'angkatanTerpilih' => $angkatanTerpilih,
            'top3' => $top3,
            'peringkat4dst' => $peringkat4dst,
            'totalSiswaAngkatan' => $siswa->count(),
        ]);
    }
}
