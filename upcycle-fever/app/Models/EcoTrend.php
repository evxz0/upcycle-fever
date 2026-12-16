<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EcoTrend extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'target_material_category',
        'multiplier',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'multiplier' => 'float',
            'is_active'  => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
