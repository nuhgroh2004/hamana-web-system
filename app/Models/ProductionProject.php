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
        'unit_number',
        'model',
        'type',
        'customer',
        'pickup_date',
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
            'pickup_date' => 'date:Y-m-d',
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
