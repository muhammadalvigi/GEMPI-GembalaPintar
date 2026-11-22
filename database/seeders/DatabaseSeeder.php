<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Akun Admin Utama
        User::create([
            'name' => 'Muhammad Alvigi',
            'username' => 'admin',
            'email' => 'admin@gembalabaik.sch.id',
            'password' => Hash::make('rahasia123'),
            'role' => 'admin',
        ]);

        // 2. Buat Tahun Ajaran Aktif
        TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
    }
}