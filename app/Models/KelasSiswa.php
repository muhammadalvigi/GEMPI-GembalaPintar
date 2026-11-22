<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KelasSiswa extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'kelas_id', 'tahun_ajaran_id'];
    
    protected $table = 'kelas_siswa';
    
    // Relasi untuk menarik nama siswa dan nama kelas
    public function user() { return $this->belongsTo(User::class); }
    public function kelas() { return $this->belongsTo(Kelas::class); }
}