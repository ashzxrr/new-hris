<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiAssessment extends Model
{
    protected $table = 'kpi_assessments';

    protected $fillable = [
        'period_id',
        'karyawan_id',
        'template_id',
        'template_versi',
        'atasan_user_id',
        'atasan_auth_id',
        'status',
        'skor_akhir',
        'predikat',
        'submitted_at',
        'finalized_at',
        'finalized_by',
        'catatan_hrd',
    ];

    protected $casts = [
        'template_versi' => 'integer',
        'skor_akhir' => 'float',
        'submitted_at' => 'datetime',
        'finalized_at' => 'datetime',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'karyawan_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(KpiTemplate::class, 'template_id');
    }

    public function atasanUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_user_id');
    }

    public function atasanAuth(): BelongsTo
    {
        return $this->belongsTo(AuthUser::class, 'atasan_auth_id');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(AuthUser::class, 'finalized_by');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(KpiScore::class, 'assessment_id');
    }
}
