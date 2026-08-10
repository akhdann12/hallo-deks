<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Ekskul;
use App\Models\Rapor;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class SiswaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'akhdan@smkkosgoro.sch.id'],
            [
                'name' => 'Muhammad Akhdan',
                'password' => Hash::make('password'),
                'role' => 'siswa',
                'email_verified_at' => now(),
            ]
        );

        $profile = StudentProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama_lengkap' => 'Muhammad Akhdan',
                'kelas' => '10-A',
                'nip' => 'TP-2020-002',
                'nik' => '3522010202850002',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Lamongan',
                'tanggal_lahir' => '1985-02-02',
                'status' => 'aktif',
                'tanggal_bergabung' => '2020-03-01',
            ]
        );

        Ekskul::query()->where('student_profile_id', $profile->id)->delete();
        Ekskul::insert([
            [
                'student_profile_id' => $profile->id,
                'nama' => 'OSIS',
                'jabatan' => 'Wakil Ketua',
                'sejak_tahun' => 2023,
                'status' => 'aktif',
                'icon' => 'fa-solid fa-users-gear',
                'warna' => 'blue',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'student_profile_id' => $profile->id,
                'nama' => 'Pramuka',
                'jabatan' => 'Anggota',
                'sejak_tahun' => 2022,
                'status' => 'aktif',
                'icon' => 'fa-solid fa-campground',
                'warna' => 'amber',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'student_profile_id' => $profile->id,
                'nama' => 'Futsal',
                'jabatan' => 'Kapten Tim',
                'sejak_tahun' => 2023,
                'status' => 'aktif',
                'icon' => 'fa-solid fa-futbol',
                'warna' => 'emerald',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Rapor::updateOrCreate(
            [
                'student_profile_id' => $profile->id,
                'semester' => 'Genap',
                'tahun_ajaran' => '2025/2026',
            ],
            [
                'rata_rata' => 88.5,
                'predikat' => 'A',
            ]
        );

        // Contoh riwayat absen 12 hari kerja terakhir (mulai kemarin) biar streak kelihatan
        // jalan tapi status HARI INI tetap "Belum Absen" sesuai desain.
        $tanggal = Carbon::now('Asia/Jakarta')->subDay();
        $dibuat = 0;
        while ($dibuat < 12) {
            if (! $tanggal->isWeekend()) {
                Absensi::updateOrCreate(
                    ['user_id' => $user->id, 'tanggal' => $tanggal->toDateString()],
                    [
                        'jam_masuk' => '06:55:00',
                        'jam_pulang' => '14:05:00',
                        'metode' => 'qr',
                        'status' => 'hadir',
                    ]
                );
                $dibuat++;
            }
            $tanggal->subDay();
        }
    }
}
