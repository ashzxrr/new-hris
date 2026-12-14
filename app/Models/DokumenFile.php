<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenFile extends Model
{
    protected $table = 'dokumen_file';

    protected $fillable = [
        'dokumen_id',
        'nama_file',
        'path',
        'mime',
        'ukuran',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(AuthUser::class, 'uploaded_by');
    }
}
