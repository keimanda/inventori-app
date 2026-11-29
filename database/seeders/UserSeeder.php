<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@stockify.local')],
            [
                'name' => 'Admin Gudang',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'AdminStockify2026!')),
            ]
        );
        $admin->role = 'admin';
        $admin->save();

        $kasir = User::firstOrCreate(
            ['email' => env('KASIR_EMAIL', 'kasir@stockify.local')],
            [
                'name' => 'Kasir Utama',
                'password' => Hash::make(env('KASIR_PASSWORD', 'KasirStockify2026!')),
            ]
        );
        $kasir->role = 'kasir';
        $kasir->save();
    }
}