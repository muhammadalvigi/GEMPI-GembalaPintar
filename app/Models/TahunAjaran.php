<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';
    
    // Sesuaikan dengan kolom di phpMyAdmin Anda
    protected $fillable = ['nama_tahun', 'semester', 'is_active']; 
}