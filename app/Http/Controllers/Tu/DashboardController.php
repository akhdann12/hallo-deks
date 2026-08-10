<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalSiswa = User::where('role', 'siswa')->count();
        $totalAktif = StudentProfile::where('status', 'aktif')->count();
        $totalNonaktif = StudentProfile::where('status', 'nonaktif')->count();

        $hariIni = Carbon::now('Asia/Jakarta')->toDateString();
        $hadirHariIni = Absensi::where('tanggal', $hariIni)->whereNotNull('jam_masuk')->count();

        $siswaTerbaru = User::where('role', 'siswa')
            ->with('studentProfile')
            ->latest('id')
            ->take(5)
            ->get()
            ->filter(fn ($u) => $u->studentProfile !== null)
            ->values();

        return view('pages.tu.home', [
            'totalSiswa' => $totalSiswa,
            'totalAktif' => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
            'hadirHariIni' => $hadirHariIni,
            'siswaTerbaru' => $siswaTerbaru,
        ]);
    }
}
