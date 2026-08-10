<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TuDemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'tu@smkkosgoro.sch.id'],
            [
                'name' => 'Admin Tata Usaha',
                'password' => Hash::make('password'),
                'role' => 'tu',
                'email_verified_at' => now(),
            ]
        );
    }
}
