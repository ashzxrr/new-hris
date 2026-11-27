<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiIndicator extends Model
{
    protected $table = 'kpi_indicators';

    public $timestamps = false;

    protected $fillable = [
        'template_id',
        'block_id',
        'group_id',
        'nama',
        'bobot',
        'urutan',
        'excel_row',
    ];

    protected $casts = [
        'bobot' => 'float',
        'urutan' => 'integer',
        'excel_row' => 'integer',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(KpiTemplate::class, 'template_id');
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(KpiBlock::class, 'block_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(KpiGroup::class, 'group_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(KpiScore::class, 'indicator_id');
    }
}
