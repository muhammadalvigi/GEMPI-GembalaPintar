<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_id')->constrained('tugas')->onDelete('cascade');
            // Merujuk ke siswa yang mengumpulkan tugas (tabel user)
            $table->foreignId('user_id')->constrained('user')->onDelete('cascade'); 
            $table->string('file_pengumpulan')->nullable();
            $table->text('catatan_siswa')->nullable();
            $table->integer('nilai')->nullable();
            $table->text('catatan_guru')->nullable();
            $table->dateTime('waktu_pengumpulan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_siswa');
    }
};