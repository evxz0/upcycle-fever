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
        'source',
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

    public function scopeFallback(Builder $query): Builder
    {
        return $query->where('source', 'fallback');
    }

    public function isAiGenerated(): bool
    {
        return $this->source === 'gemini_ai';
    }
}
