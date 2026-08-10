<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Services\GreetingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $profile = $user->studentProfile;

        $hariIni = Carbon::now('Asia/Jakarta')->toDateString();

        $absenHariIni = Absensi::where('user_id', $user->id)
            ->where('tanggal', $hariIni)
            ->first();

        $streak = Absensi::hitungStreak($user->id);
        $peringkat = $this->hitungPeringkat($user->id, $streak);

        return view('pages.siswa.home', [
            'sapaan' => GreetingService::sapaan(),
            'user' => $user,
            'profile' => $profile,
            'absenHariIni' => $absenHariIni,
            'streak' => $streak,
            'peringkat' => $peringkat,
        ]);
    }

    /**
     * Peringkat sederhana: urutkan semua siswa berdasarkan streak absen,
     * lalu cari posisi user saat ini.
     */
    private function hitungPeringkat(int $userId, int $streakSaya): int
    {
        $semuaSiswaId = DB::table('users')->where('role', 'siswa')->pluck('id');

        $streaks = $semuaSiswaId->map(fn ($id) => [
            'id' => $id,
            'streak' => Absensi::hitungStreak($id),
        ])->sortByDesc('streak')->values();

        $posisi = $streaks->search(fn ($item) => $item['id'] === $userId);

        return $posisi === false ? $streaks->count() + 1 : $posisi + 1;
    }
}
