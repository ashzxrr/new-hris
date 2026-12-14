<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dokumen extends Model
{
    use SoftDeletes;

    protected $table = 'dokumen';

    protected $fillable = [
        'no_dokumen',
        'judul',
        'kategori_dokumen_id',
        'tanggal_dokumen',
        'tanggal_kadaluarsa',
        'penerbit',
        'keterangan',
        'ada_hardcopy',
        'rak_arsip_id',
        'no_map',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dokumen' => 'date',
            'tanggal_kadaluarsa' => 'date',
            'ada_hardcopy' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriDokumen::class, 'kategori_dokumen_id');
    }

    public function rak(): BelongsTo
    {
        return $this->belongsTo(RakArsip::class, 'rak_arsip_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(AuthUser::class, 'created_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DokumenFile::class, 'dokumen_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DokumenLog::class, 'dokumen_id');
    }
}
