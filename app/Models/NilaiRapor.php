<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use \App\Models\Concerns\BelongsToTahunAjaran;

class NilaiRapor extends Model
{
    use BelongsToTahunAjaran;
    protected $table = 'nilai_rapor';
    protected $guarded = [];

    public function siswa()
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }
}