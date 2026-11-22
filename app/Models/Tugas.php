<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    protected $table = 'tugas';
    protected $guarded = ['id'];

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    // Fungsi 'pengumpulan' ini yang dicari oleh Controller Anda di baris 17
    public function pengumpulan()
    {
        return $this->hasMany(TugasSiswa::class, 'tugas_id');
    }
}