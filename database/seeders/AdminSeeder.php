<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = (string) env('ADMIN_USERNAME', 'admin');
        $name = (string) env('ADMIN_NAME', 'Administrator');
        $email = (string) env('ADMIN_EMAIL', 'aryayuda0909@gmail.com');
        $password = (string) env('ADMIN_PASSWORD', 'admin12345');

        User::query()->updateOrCreate(
            ['username' => $username],
            [
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]
        );
    }
}
