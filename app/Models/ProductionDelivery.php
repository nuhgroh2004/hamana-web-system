<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionDelivery extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'pickup_date',
        'pickup_time',
        'picker',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pickup_date' => 'date:Y-m-d',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ProductionProject::class, 'project_id');
    }
}
