<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LokasiArsip extends Model
{
    protected $table = 'lokasi_arsip';

    protected $fillable = ['kode', 'nama', 'keterangan'];

    public function rak(): HasMany
    {
        return $this->hasMany(RakArsip::class, 'lokasi_arsip_id');
    }
}
