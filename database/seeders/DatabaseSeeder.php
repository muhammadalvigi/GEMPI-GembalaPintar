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
        // Password diambil dari SEED_ADMIN_PASSWORD di .env agar tidak ada
        // kredensial asli yang tertulis di kode/repo publik.
        $adminPassword = env('SEED_ADMIN_PASSWORD');

        if ($adminPassword) {
            User::updateOrCreate(
                ['username' => 'admin'],
                [
                    'name' => 'Muhammad Alvigi',
                    'email' => 'admin@gembalabaik.sch.id',
                    'password' => Hash::make($adminPassword),
                    'role' => 'admin',
                ]
            );
        } else {
            $this->command?->warn('SEED_ADMIN_PASSWORD belum diisi di .env, akun admin tidak dibuat/diperbarui.');
        }

        // 2. Buat Tahun Ajaran Aktif
        TahunAjaran::firstOrCreate(
            ['nama_tahun' => '2026/2027', 'semester' => 'Ganjil'],
            ['is_active' => true]
        );
    }
}
