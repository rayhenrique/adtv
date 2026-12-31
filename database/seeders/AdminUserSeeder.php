<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $email = (string) env('ADMIN_SEED_EMAIL', 'admin@adteotoniovilela.com.br');
        $name = (string) env('ADMIN_SEED_NAME', 'Administrador ADTV');
        $password = (string) env('ADMIN_SEED_PASSWORD', 'password');

        $headquartersId = DB::table('congregations')
            ->where('slug', 'templo-sede')
            ->value('id');

        DB::table('users')->updateOrInsert(
            ['email' => $email],
            [
                'name' => $name,
                'email_verified_at' => $now,
                'password' => Hash::make($password),
                'role' => 'admin',
                'congregation_id' => $headquartersId,
                'phone' => null,
                'avatar_path' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
