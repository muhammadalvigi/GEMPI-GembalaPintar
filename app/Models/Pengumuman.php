<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    use HasFactory;

    // Menentukan nama tabel secara eksplisit agar cocok dengan phpMyAdmin
    protected $table = 'pengumuman'; 

    protected $fillable = [
        'judul',
        'kategori',
        'isi',
        'penulis'
    ];
}