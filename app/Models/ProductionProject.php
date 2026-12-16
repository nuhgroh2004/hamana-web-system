<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionProject extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'production_number',
        'model',
        'type',
        'customer',
        'started_at',
        'finished_at',
        'defect_status',
        'notes',
        'step',
        'progress',
        'progress_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime:Y-m-d\TH:i',
            'finished_at' => 'datetime:Y-m-d\TH:i',
            'step' => 'integer',
            'progress' => 'array',
            'progress_at' => 'array',
        ];
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(ProductionIncident::class, 'project_id');
    }
}
