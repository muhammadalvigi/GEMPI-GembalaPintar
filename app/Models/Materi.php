<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \App\Models\Concerns\BelongsToTahunAjaran;

class Materi extends Model
{
    use BelongsToTahunAjaran;
    protected $table = 'materi';
    protected $guarded = ['id'];

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function tugasSiswa()
    {
        return $this->hasMany(TugasSiswa::class, 'materi_id');
    }
}