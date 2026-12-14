<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use App\Support\SqlDateExpressions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    public function scopeKaryawanBaru(Builder $query): Builder
    {
        $cutoff = CarbonImmutable::today()->subMonthsNoOverflow(3)->toDateString();
        $driver = $query->getQuery()->getConnection()->getDriverName();
        $threeMonthsAfterStart = SqlDateExpressions::threeMonthsAfter('tanggal_masuk', $driver);

        return $query
            ->whereNotNull('tanggal_masuk')
            ->where(function (Builder $query) use ($cutoff, $threeMonthsAfterStart): void {
                $query->where(function (Builder $active) use ($cutoff): void {
                    $active->where('is_active', true)
                        ->whereDate('tanggal_masuk', '>', $cutoff);
                })->orWhere(function (Builder $exited) use ($threeMonthsAfterStart): void {
                    $exited->whereNotNull('tanggal_resign')
                        ->whereRaw("tanggal_resign < {$threeMonthsAfterStart}");
                });
            });
    }

    protected function masaKerjaHari(): Attribute
    {
        return Attribute::get(function (): ?int {
            if (! $this->tanggal_masuk) {
                return null;
            }

            $tanggalAkhir = $this->tanggal_resign ?? (
                $this->is_active ? CarbonImmutable::today() : null
            );

            if (! $tanggalAkhir) {
                return null;
            }

            return (int) $this->tanggal_masuk->diffInDays($tanggalAkhir, false);
        });
    }

    protected function isKaryawanBaru(): Attribute
    {
        return Attribute::get(function (): bool {
            if (! $this->tanggal_masuk) {
                return false;
            }

            if ($this->tanggal_resign) {
                $threeMonthsAfterStart = CarbonImmutable::parse($this->tanggal_masuk)->addMonthsNoOverflow(3);

                return $this->tanggal_resign->lt($threeMonthsAfterStart);
            }

            return (bool) $this->is_active
                && $this->tanggal_masuk->gt(CarbonImmutable::today()->subMonthsNoOverflow(3));
        });
    }
}
