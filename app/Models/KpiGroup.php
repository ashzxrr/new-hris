<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiGroup extends Model
{
    protected $table = 'kpi_groups';

    public $timestamps = false;

    protected $fillable = [
        'block_id',
        'nama',
        'deskripsi',
        'bobot',
        'urutan',
    ];

    protected $casts = [
        'bobot' => 'float',
        'urutan' => 'integer',
    ];

    public function block(): BelongsTo
    {
        return $this->belongsTo(KpiBlock::class, 'block_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(KpiIndicator::class, 'group_id');
    }
}
