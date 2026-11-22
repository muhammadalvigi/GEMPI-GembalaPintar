<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::create('tahun_akademik', function (Blueprint $table) {
        $table->id();
        $table->string('tahun_ajaran'); // Contoh: "2026/2027"
        $table->enum('semester', ['Ganjil', 'Genap']);
        $table->boolean('status_aktif')->default(false); // Hanya 1 yang boleh aktif
        $table->timestamps();
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tahun_akademiks');
    }
};
