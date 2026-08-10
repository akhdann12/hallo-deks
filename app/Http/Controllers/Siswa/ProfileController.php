<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $profile = $user->studentProfile()->with(['ekskuls', 'rapors'])->firstOrFail();

        return view('pages.siswa.profile', [
            'user' => $user,
            'profile' => $profile,
            'ekskuls' => $profile->ekskuls,
            'raporTerbaru' => $profile->rapors()->latest('id')->first(),
        ]);
    }

    /**
     * Upload/ganti foto profil siswa. Foto ini juga dipakai sebagai foto acuan
     * buat verifikasi wajah pas absen (lihat AbsenController + absen.blade.php).
     */
    public function updatePhoto(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            // Difoto/dipilih lalu di-crop & di-resize di browser (canvas), jadi yang sampai
            // ke sini udah persegi & ukurannya konsisten. Divalidasi max 3MB buat jaga-jaga.
            'foto' => ['required', 'image', 'max:3072'],
        ], [
            'foto.required' => 'Pilih foto dulu.',
            'foto.image' => 'File harus berupa gambar (jpg/png/dll).',
            'foto.max' => 'Ukuran foto maksimal 3MB.',
        ]);

        $profile = Auth::user()->studentProfile;

        // hapus foto lama biar storage ga numpuk-numpuk
        if ($profile->foto) {
            Storage::disk('public')->delete($profile->foto);
        }

        $path = $request->file('foto')->store('profile-photos', 'public');

        $profile->update(['foto' => $path]);

        $pesan = 'Foto profil berhasil diperbarui.';

        return $request->wantsJson()
            ? response()->json(['message' => $pesan, 'url' => asset('storage/' . $path)])
            : back()->with('success', $pesan);
    }
}