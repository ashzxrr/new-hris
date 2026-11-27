<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiBlock extends Model
{
    protected $table = 'kpi_blocks';

    public $timestamps = false;

    protected $fillable = [
        'template_id',
        'nama',
        'kategori',
        'bobot',
        'urutan',
    ];

    protected $casts = [
        'bobot' => 'float',
        'urutan' => 'integer',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(KpiTemplate::class, 'template_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(KpiGroup::class, 'block_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(KpiIndicator::class, 'block_id');
    }
}
