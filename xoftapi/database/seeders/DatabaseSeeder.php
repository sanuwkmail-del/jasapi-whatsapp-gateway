<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => env('ADMIN_USERNAME', 'jasapiadmin')],
            [
                'name' => env('ADMIN_NAME', 'JasApi Admin'),
                'email' => env('ADMIN_EMAIL', 'admin@jasapi.local'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'jasapi12345')),
            ]
        );
    }
}
