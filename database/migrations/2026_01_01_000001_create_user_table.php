<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'guru', 'ortu'])->default('ortu');
            $table->string('kelas')->nullable();
            $table->string('wali_kelas')->nullable();
            $table->string('foto')->nullable();
            $table->string('mata_pelajaran')->nullable();
            $table->text('riwayat_pendidikan')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user');
    }
};