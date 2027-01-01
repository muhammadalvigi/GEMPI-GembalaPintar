<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \App\Models\Concerns\BelongsToTahunAjaran;

class Absensi extends Model
{
    use BelongsToTahunAjaran;
    protected $table = 'absensi';
    protected $guarded = ['id'];

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function siswa()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}