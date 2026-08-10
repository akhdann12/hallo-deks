<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Ekskul;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiswaController extends Controller
{
    /**
     * Daftar akun siswa. Bisa dicari (nama/email/kelas) & difilter per kelas.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kelas = trim((string) $request->query('kelas', ''));

        $siswaQuery = User::query()
            ->where('role', 'siswa')
            ->with('studentProfile')
            // hanya siswa yang sudah punya data profil yang ditampilkan di daftar ini
            ->whereHas('studentProfile');

        if ($kelas !== '') {
            $siswaQuery->whereHas('studentProfile', fn ($query) => $query->where('kelas', $kelas));
        }

        if ($q !== '') {
            $siswaQuery->where(function ($outer) use ($q) {
                $outer->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhereHas('studentProfile', function ($query) use ($q) {
                        $query->where('nama_lengkap', 'like', "%{$q}%")
                            ->orWhere('kelas', 'like', "%{$q}%")
                            ->orWhere('nip', 'like', "%{$q}%");
                    });
            });
        }

        $siswa = $siswaQuery->orderBy('name')->paginate(10)->withQueryString();

        $daftarKelas = StudentProfile::query()
            ->whereNotNull('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        return view('pages.tu.siswa.index', [
            'siswa' => $siswa,
            'daftarKelas' => $daftarKelas,
            'q' => $q,
            'kelasTerpilih' => $kelas,
        ]);
    }

    public function create(): View
    {
        return view('pages.tu.siswa.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => $data['nama_lengkap'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'siswa',
                'email_verified_at' => now(),
            ]);

            $fotoPath = null;
            if ($request->hasFile('foto')) {
                $fotoPath = $request->file('foto')->store('profile-photos', 'public');
            }

            $profile = StudentProfile::create([
                'user_id' => $user->id,
                'nama_lengkap' => $data['nama_lengkap'],
                'kelas' => $data['kelas'],
                'nip' => $data['nip'] ?? null,
                'nik' => $data['nik'] ?? null,
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'status' => $data['status'],
                'tanggal_bergabung' => $data['tanggal_bergabung'] ?? null,
                'foto' => $fotoPath,
            ]);

            $this->simpanEkskul($profile, $data['ekskul'] ?? []);
        });

        return redirect()
            ->route('tu.siswa.index')
            ->with('success', 'Akun siswa berhasil dibuat.');
    }

    public function edit(User $siswa): View
    {
        abort_unless($siswa->role === 'siswa', 404);

        $profile = $siswa->studentProfile()->with('ekskuls')->firstOrFail();

        return view('pages.tu.siswa.edit', [
            'siswa' => $siswa,
            'profile' => $profile,
        ]);
    }

    public function update(Request $request, User $siswa): RedirectResponse
    {
        abort_unless($siswa->role === 'siswa', 404);

        $data = $this->validasi($request, $siswa->id);

        DB::transaction(function () use ($data, $request, $siswa) {
            $akunUpdate = [
                'name' => $data['nama_lengkap'],
                'email' => $data['email'],
            ];

            if (! empty($data['password'])) {
                $akunUpdate['password'] = Hash::make($data['password']);
            }

            $siswa->update($akunUpdate);

            $profile = $siswa->studentProfile ?? new StudentProfile(['user_id' => $siswa->id]);

            $fotoPath = $profile->foto;
            if ($request->hasFile('foto')) {
                if ($fotoPath) {
                    Storage::disk('public')->delete($fotoPath);
                }
                $fotoPath = $request->file('foto')->store('profile-photos', 'public');
            }

            $profile->fill([
                'user_id' => $siswa->id,
                'nama_lengkap' => $data['nama_lengkap'],
                'kelas' => $data['kelas'],
                'nip' => $data['nip'] ?? null,
                'nik' => $data['nik'] ?? null,
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'status' => $data['status'],
                'tanggal_bergabung' => $data['tanggal_bergabung'] ?? null,
                'foto' => $fotoPath,
            ])->save();

            $this->simpanEkskul($profile, $data['ekskul'] ?? []);
        });

        return redirect()
            ->route('tu.siswa.index')
            ->with('success', 'Akun siswa berhasil diperbarui.');
    }

    public function destroy(User $siswa): RedirectResponse
    {
        abort_unless($siswa->role === 'siswa', 404);

        // Foto profil & foto absen tidak dihapus otomatis dari storage supaya
        // riwayat absen (kalau di re-create manual) tidak kehilangan jejak file;
        // student_profile, ekskul, rapor, & absensi ikut kehapus lewat cascadeOnDelete().
        $siswa->delete();

        return redirect()
            ->route('tu.siswa.index')
            ->with('success', 'Akun siswa berhasil dihapus.');
    }

    /**
     * Sinkronisasi ekskul: baris dengan 'id' -> update, tanpa 'id' -> baru dibuat,
     * ekskul lama yang tidak ada lagi di input -> dihapus.
     */
    private function simpanEkskul(StudentProfile $profile, array $baris): void
    {
        $idDipertahankan = [];

        foreach ($baris as $item) {
            $nama = trim((string) ($item['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }

            $payload = [
                'student_profile_id' => $profile->id,
                'nama' => $nama,
                'jabatan' => $item['jabatan'] ?? 'Anggota',
                'sejak_tahun' => $item['sejak_tahun'] ?? now()->year,
                'status' => in_array($item['status'] ?? 'aktif', ['aktif', 'nonaktif'], true) ? $item['status'] : 'aktif',
                'warna' => in_array($item['warna'] ?? 'blue', ['blue', 'amber', 'emerald'], true) ? $item['warna'] : 'blue',
                'icon' => $item['icon'] ?: 'fa-solid fa-people-group',
            ];

            if (! empty($item['id'])) {
                $ekskul = Ekskul::where('student_profile_id', $profile->id)->find($item['id']);
                if ($ekskul) {
                    $ekskul->update($payload);
                    $idDipertahankan[] = $ekskul->id;
                    continue;
                }
            }

            $baru = Ekskul::create($payload);
            $idDipertahankan[] = $baru->id;
        }

        Ekskul::where('student_profile_id', $profile->id)
            ->whereNotIn('id', $idDipertahankan)
            ->delete();
    }

    private function validasi(Request $request, ?int $abaikanUserId = null): array
    {
        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($abaikanUserId),
            ],
            'password' => [$abaikanUserId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'kelas' => ['required', 'string', 'max:20'],
            'nip' => ['nullable', 'string', 'max:40'],
            'nik' => ['nullable', 'string', 'max:20'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'tanggal_bergabung' => ['nullable', 'date'],
            'foto' => ['nullable', 'image', 'max:3072'],

            'ekskul' => ['nullable', 'array'],
            'ekskul.*.id' => ['nullable', 'integer'],
            'ekskul.*.nama' => ['nullable', 'string', 'max:100'],
            'ekskul.*.jabatan' => ['nullable', 'string', 'max:100'],
            'ekskul.*.sejak_tahun' => ['nullable', 'integer', 'digits:4'],
            'ekskul.*.status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'ekskul.*.warna' => ['nullable', Rule::in(['blue', 'amber', 'emerald'])],
            'ekskul.*.icon' => ['nullable', 'string', 'max:100'],
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);
    }
}
