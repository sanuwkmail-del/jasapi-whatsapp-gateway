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
            ['username' => env('ADMIN_USERNAME', 'smartxoftapi')],
            [
                'name' => env('ADMIN_NAME', 'Smartxoft Admin'),
                'email' => env('ADMIN_EMAIL', 'admin@xoftapi.local'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'xodtapi12345')),
            ]
        );
    }
}
