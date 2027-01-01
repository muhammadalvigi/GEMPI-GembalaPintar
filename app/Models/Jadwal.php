<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \App\Models\Concerns\BelongsToTahunAjaran;

class Jadwal extends Model
{
    use BelongsToTahunAjaran;
    protected $table = 'jadwal';
    
    // Sesuaikan dengan kolom asli di database Anda
    protected $fillable = [
        'hari', 
        'jam_mulai', 
        'jam_selesai', 
        'mata_pelajaran', 
        'kelas_id', 
        'guru_id', 
        'tahun_ajaran_id'
    ];
    
    // Relasi opsional jika diperlukan di view
    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }
}