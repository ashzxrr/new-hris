<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiScore extends Model
{
    protected $table = 'kpi_scores';

    protected $fillable = [
        'assessment_id',
        'indicator_id',
        'nilai',
        'catatan',
    ];

    protected $casts = [
        'nilai' => 'float',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(KpiAssessment::class, 'assessment_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'indicator_id');
    }
}
