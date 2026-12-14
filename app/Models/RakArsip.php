<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RakArsip extends Model
{
    protected $table = 'rak_arsip';

    protected $fillable = ['lokasi_arsip_id', 'no_rak', 'keterangan'];

    public function lokasiArsip(): BelongsTo
    {
        return $this->belongsTo(LokasiArsip::class, 'lokasi_arsip_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'rak_arsip_id');
    }
}
