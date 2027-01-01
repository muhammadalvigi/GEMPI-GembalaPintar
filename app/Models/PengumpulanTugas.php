<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use \App\Models\Concerns\BelongsToTahunAjaran;

class PengumpulanTugas extends Model
{
    use BelongsToTahunAjaran;
    use HasFactory;

    protected $table = 'pengumpulan_tugas';

    protected $fillable = [
        'tugas_id',
        'jadwal_id',
        'siswa_id',
        'user_id',
        'nama_siswa',
        'kelas_siswa',
        'judul_tugas',
        'file_path',
        'nama_file_asli',
        'catatan_siswa',
        'nilai',
        'catatan_guru',
        'status',
        'dinilai_at',
    ];

    protected $casts = [
        'dinilai_at' => 'datetime',
    ];

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function tugas()
    {
        return $this->belongsTo(Tugas::class, 'tugas_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}