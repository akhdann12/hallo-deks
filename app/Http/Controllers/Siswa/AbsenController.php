<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\View\View;

class AbsenController extends Controller
{
    // Jadwal sekolah — nanti bisa dipindah ke config/database kalau mau bisa diatur admin
    private const JAM_MASUK = '07:00:00';
    private const JAM_PULANG = '14:00:00';
    private const TOLERANSI_MENIT = 15;

    // Ambang batas jarak wajah (euclidean distance dari face-api.js). Makin kecil = makin mirip.
    // Diketatin ke 0.45 (baku umum face-api.js 0.6, sebelumnya 0.5) soalnya masih ada laporan
    // muka yang beda tetap ke-anggap cocok. Kalau ternyata orangnya sendiri malah sering ditolak,
    // ini bisa dinaikkan lagi pelan-pelan, tapi utamakan ketat dulu.
    private const SKOR_AMBANG_BATAS = 0.45;

    public function index(): View
    {
        $user = Auth::user();
        $hariIni = Carbon::now('Asia/Jakarta')->toDateString();

        $absenHariIni = Absensi::where('user_id', $user->id)
            ->where('tanggal', $hariIni)
            ->first();

        $profile = $user->studentProfile;
        $profileFotoUrl = $profile && $profile->foto ? asset('storage/' . $profile->foto) : null;

        return view('pages.siswa.absen', [
            'user' => $user,
            'tanggalHariIni' => Carbon::now('Asia/Jakarta'),
            'jamMasuk' => self::JAM_MASUK,
            'jamPulang' => self::JAM_PULANG,
            'toleransi' => self::TOLERANSI_MENIT,
            'absenHariIni' => $absenHariIni,
            'profileFotoUrl' => $profileFotoUrl,
            'skorAmbangBatas' => self::SKOR_AMBANG_BATAS,
        ]);
    }

    /**
     * Check-in absen masuk. Dipanggil dari modal kamera (fetch/AJAX, metode qr atau manual)
     * lewat JS di absen.blade.php. Tetap balikin redirect kalau dipanggil tanpa JS (fallback).
     */
    public function checkIn(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $sekarang = Carbon::now('Asia/Jakarta');
        $hariIni = $sekarang->toDateString();

        $metode = in_array($request->input('metode'), ['qr', 'manual'], true)
            ? $request->input('metode')
            : 'manual';

        $sudahAbsen = Absensi::where('user_id', $user->id)
            ->where('tanggal', $hariIni)
            ->exists();

        if ($sudahAbsen) {
            $pesan = 'Kamu sudah absen masuk hari ini.';
            return $request->wantsJson()
                ? response()->json(['message' => $pesan], 409)
                : back()->with('info', $pesan);
        }

        $fotoPath = null;
        $skorKecocokan = null;

        // Absen wajah ('manual', dari modal kamera) WAJIB lewat verifikasi wajah di browser
        // (face-api.js, bandingin selfie vs foto profil) dulu sebelum sampai sini. Backend
        // tetap ngecek ulang skornya sebagai lapisan kedua, bukan cuma percaya begitu aja.
        if ($metode === 'manual') {
            $profile = $user->studentProfile;

            if (! $profile || ! $profile->foto) {
                $pesan = 'Kamu belum punya foto profil. Upload foto profil dulu sebelum bisa absen wajah.';
                return $request->wantsJson()
                    ? response()->json(['message' => $pesan], 422)
                    : back()->with('error', $pesan);
            }

            $request->validate([
                'foto' => ['required', 'string', 'starts_with:data:image/'],
                'skor_kecocokan' => ['required', 'numeric', 'min:0', 'max:1'],
            ], [
                'foto.required' => 'Foto selfie tidak ditemukan, coba ambil ulang.',
                'skor_kecocokan.required' => 'Verifikasi wajah belum selesai, coba lagi.',
            ]);

            $skorKecocokan = (float) $request->input('skor_kecocokan');

            // Fail closed: skor yang aneh (NaN/infinite) dianggap TIDAK cocok, bukan dianggap cocok.
            if (! is_finite($skorKecocokan) || $skorKecocokan > self::SKOR_AMBANG_BATAS) {
                $pesan = 'Wajah tidak cocok dengan foto profil. Absen dibatalkan.';
                return $request->wantsJson()
                    ? response()->json(['message' => $pesan], 422)
                    : back()->with('error', $pesan);
            }

            $fotoPath = $this->simpanFotoAbsen($request->input('foto'), $user->id);
        }

        $batasTepatWaktu = Carbon::parse($hariIni . ' ' . self::JAM_MASUK, 'Asia/Jakarta')
            ->addMinutes(self::TOLERANSI_MENIT);

        Absensi::create([
            'user_id' => $user->id,
            'tanggal' => $hariIni,
            'jam_masuk' => $sekarang->format('H:i:s'),
            'metode' => $metode, // 'qr' kalau dari scan barcode, 'manual' kalau dari absen wajah
            'status' => $sekarang->lte($batasTepatWaktu) ? 'hadir' : 'terlambat',
            'foto_absen' => $fotoPath,
            'skor_kecocokan' => $skorKecocokan,
        ]);

        $pesan = 'Absen masuk berhasil dicatat.';

        return $request->wantsJson()
            ? response()->json(['message' => $pesan])
            : back()->with('success', $pesan);
    }

    /**
     * Simpan foto selfie hasil absen (base64 data URL dari canvas) ke storage/public/absen-photos.
     * Balikin path relatif buat disimpan di kolom foto_absen.
     */
    private function simpanFotoAbsen(string $dataUrl, int $userId): ?string
    {
        if (! preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/', $dataUrl, $match)) {
            return null;
        }

        $ekstensi = $match[1] === 'jpg' ? 'jpeg' : $match[1];
        $isi = base64_decode($match[2]);

        if ($isi === false) {
            return null;
        }

        $namaFile = 'absen-photos/' . $userId . '-' . Str::random(12) . '.' . $ekstensi;
        Storage::disk('public')->put($namaFile, $isi);

        return $namaFile;
    }

    /**
     * Check-out absen pulang. Sama kaya checkIn(), sekarang juga WAJIB verifikasi
     * wajah dulu di browser (face-api.js, lihat absensiCamera() di absen.blade.php)
     * sebelum sampai sini. Backend tetap ngecek ulang skornya sebagai lapisan kedua.
     */
    public function checkOut(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $hariIni = Carbon::now('Asia/Jakarta')->toDateString();

        $absen = Absensi::where('user_id', $user->id)
            ->where('tanggal', $hariIni)
            ->first();

        if (! $absen || ! $absen->jam_masuk) {
            $pesan = 'Kamu belum absen masuk hari ini.';
            return $request->wantsJson()
                ? response()->json(['message' => $pesan], 422)
                : back()->with('error', $pesan);
        }

        if ($absen->jam_pulang) {
            $pesan = 'Kamu sudah absen pulang hari ini.';
            return $request->wantsJson()
                ? response()->json(['message' => $pesan], 409)
                : back()->with('info', $pesan);
        }

        $profile = $user->studentProfile;

        if (! $profile || ! $profile->foto) {
            $pesan = 'Kamu belum punya foto profil. Upload foto profil dulu sebelum bisa absen wajah.';
            return $request->wantsJson()
                ? response()->json(['message' => $pesan], 422)
                : back()->with('error', $pesan);
        }

        $request->validate([
            'foto' => ['required', 'string', 'starts_with:data:image/'],
            'skor_kecocokan' => ['required', 'numeric', 'min:0', 'max:1'],
        ], [
            'foto.required' => 'Foto selfie tidak ditemukan, coba ambil ulang.',
            'skor_kecocokan.required' => 'Verifikasi wajah belum selesai, coba lagi.',
        ]);

        $skorKecocokan = (float) $request->input('skor_kecocokan');

        // Fail closed: skor yang aneh (NaN/infinite) dianggap TIDAK cocok, bukan dianggap cocok.
        if (! is_finite($skorKecocokan) || $skorKecocokan > self::SKOR_AMBANG_BATAS) {
            $pesan = 'Wajah tidak cocok dengan foto profil. Absen pulang dibatalkan.';
            return $request->wantsJson()
                ? response()->json(['message' => $pesan], 422)
                : back()->with('error', $pesan);
        }

        $fotoPath = $this->simpanFotoAbsen($request->input('foto'), $user->id);

        $absen->update([
            'jam_pulang' => Carbon::now('Asia/Jakarta')->format('H:i:s'),
            'foto_pulang' => $fotoPath,
            'skor_kecocokan_pulang' => $skorKecocokan,
        ]);

        $pesan = 'Absen pulang berhasil dicatat.';

        return $request->wantsJson()
            ? response()->json(['message' => $pesan])
            : back()->with('success', $pesan);
    }
}