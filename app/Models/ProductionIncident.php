<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionIncident extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'date',
        'title',
        'severity',
        'step',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ProductionProject::class, 'project_id');
    }
}
