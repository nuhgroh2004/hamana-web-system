<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HamanaDocument extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'judul',
        'keterangan',
        'path',
        'nama_file',
        'mime_type',
        'ukuran',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ukuran' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
