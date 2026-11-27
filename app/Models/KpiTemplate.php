<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiTemplate extends Model
{
    protected $table = 'kpi_templates';

    protected $fillable = [
        'kode',
        'nama',
        'model',
        'skala',
        'versi',
        'is_active',
    ];

    protected $casts = [
        'skala' => 'array',
        'versi' => 'integer',
        'is_active' => 'boolean',
    ];

    public function blocks(): HasMany
    {
        return $this->hasMany(KpiBlock::class, 'template_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(KpiIndicator::class, 'template_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(KpiAssessment::class, 'template_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'kpi_template_id');
    }
}
