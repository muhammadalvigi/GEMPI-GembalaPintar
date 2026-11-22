<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_rapor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->string('mata_pelajaran');
            $table->integer('nilai_tugas')->default(0);
            $table->integer('nilai_uts')->default(0);
            $table->integer('nilai_uas')->default(0);
            $table->integer('nilai_akhir')->default(0); // Rata-rata atau bobot tertentu
            $table->string('predikat', 2)->nullable(); // A, B, C, D
            $table->text('deskripsi')->nullable();
            
            // FK ke tabel user (yang role nya ortu/siswa)
            $table->foreign('siswa_id')->references('id')->on('user')->onDelete('cascade');
            $table->timestamps();
        });
        
        // Buat tabel untuk mengunci nilai agar tidak bisa diedit setelah Rapor dicetak
        Schema::create('status_rapor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->boolean('is_locked')->default(false); // true = Kunci, false = Terbuka
            $table->foreign('siswa_id')->references('id')->on('user')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_rapor');
        Schema::dropIfExists('nilai_rapor');
    }
};