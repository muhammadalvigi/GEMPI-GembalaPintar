<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';
    protected $fillable = ['nama_kelas', 'tingkat', 'wali_kelas'];

    // Tambahkan relasi ini untuk menghitung siswa
    public function siswa()
    {
        return $this->hasMany(User::class, 'kelas', 'nama_kelas')->where('role', 'ortu');
    }
}