<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
         User::firstOrCreate(
            ['email' => 'KelirAdminKarering@gmail.com'],
            [
                'name' => 'kelirkateringadmin',
                'email' => 'KelirAdminKarering@gmail.com',
                'password' => Hash::make('AdminKelirLanang2025'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );
    }
}
