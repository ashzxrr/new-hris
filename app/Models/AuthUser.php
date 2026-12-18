<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AuthUser extends Authenticatable
{
    use HasFactory;

    protected $table = 'auth_users';

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'can_review_kpi',
        'is_active',
        'karyawan_id',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
        'is_active' => 'boolean',
        'can_review_kpi' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function canReviewKpi(): bool
    {
        return $this->role === 'penilai' || $this->can_review_kpi;
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'karyawan_id');
    }
}
