<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    protected $table = 'users';

    public function tl()
    {
        return $this->belongsTo(User::class, 'tl_id');
    }

    public function anggota()
    {
        return $this->hasMany(User::class, 'tl_id');
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(User::class, 'atasan_id')->where('is_active', 1);
    }

    public function kpiTemplate(): BelongsTo
    {
        return $this->belongsTo(KpiTemplate::class, 'kpi_template_id');
    }

    protected $fillable = [
        'pin',
        'nip',
        'nama',
        'nik',
        'jk',
        'job_title',
        'job_level',
        'bagian',
        'departemen',
        'kategori_gaji',
        'tl_id',
        'is_active',
        'tanggal_masuk',
        'tanggal_resign',
        'alasan_resign',
        'alamat',
        'no_hp',
        'tempat_lahir',
        'tanggal_lahir',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'tanggal_resign' => 'date',
        ];
    }
}
