<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use \App\Models\Concerns\BelongsToTahunAjaran;

class StatusRapor extends Model
{
    use BelongsToTahunAjaran;
    protected $table = 'status_rapor';
    protected $guarded = [];
}