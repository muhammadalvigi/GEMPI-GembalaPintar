<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use App\Models\TahunAjaran;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Membagikan variabel $ta_aktif ke semua file antarmuka (View) secara otomatis
        View::composer('*', function ($view) {
            // Pengecekan tabel ini penting agar tidak error saat menjalankan php artisan migrate:fresh
            if (Schema::hasTable('tahun_ajaran')) {
                $ta_aktif = TahunAjaran::where('is_active', true)->first();
                $view->with('ta_aktif', $ta_aktif);
            }
        });
    }
}