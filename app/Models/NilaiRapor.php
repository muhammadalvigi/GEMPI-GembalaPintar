<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class NilaiRapor extends Model
{
    protected $table = 'nilai_rapor';
    protected $guarded = [];

    public function siswa()
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }
}