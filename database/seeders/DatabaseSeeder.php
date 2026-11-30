<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesSeeder::class);

        if ($email = env('ADMIN_EMAIL')) {
            $admin = User::firstOrCreate(['email' => $email], [
                'name' => env('ADMIN_NAME', 'Crapanzano Martin'),
                'password' => Hash::make(env('ADMIN_PASSWORD')),
                'email_verified_at' => now(),
            ]);
            $admin->assignRole('admin');
        }

        $this->call(ProjetsSeeder::class);
    }
}
