<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tool extends Model
{
    use HasFactory;

    public const BASE_CRAFT_DURATION_MS = 2000;
    public const SPEED_REDUCTION_PER_LEVEL = 0.20;
    public const MIN_CRAFT_DURATION_MS = 600;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'action_type',
        'description',
        'level_required',
        'coin_cost',
        'max_level',
        'is_shop_item',
        'effect_description',
        'upgrade_tiers',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'level_required' => 'integer',
            'coin_cost'      => 'integer',
            'max_level'      => 'integer',
            'is_shop_item'   => 'boolean',
            'upgrade_tiers'  => 'array',
            'sort_order'     => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($tool) {
            if (empty($tool->slug)) {
                $tool->slug = Str::slug($tool->name) . '-' . Str::random(4);
            }
        });
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function userTools(): HasMany
    {
        return $this->hasMany(UserTool::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_tools')
            ->withPivot(['level', 'upgraded_at'])
            ->withTimestamps();
    }

    public function tierForLevel(int $level): ?array
    {
        foreach ($this->upgrade_tiers ?? [] as $tier) {
            if ((int) ($tier['level'] ?? 0) === $level) {
                return $tier;
            }
        }

        return null;
    }

    public function upgradeCostForLevel(int $nextLevel): ?int
    {
        $tier = $this->tierForLevel($nextLevel);
        if ($tier !== null && array_key_exists('cost', $tier)) {
            return (int) $tier['cost'];
        }

        return $nextLevel > 1 && $this->coin_cost > 0 ? $this->coin_cost : null;
    }

    public function durationMultiplierForLevel(int $level): float
    {
        $effectiveLevel = max(1, min(max(1, (int) $this->max_level), $level));
        $reduction = ($effectiveLevel - 1) * self::SPEED_REDUCTION_PER_LEVEL;

        return max(0.30, round(1.0 - $reduction, 2));
    }

    public function speedBonusPercentForLevel(int $level): int
    {
        return (int) round((1.0 - $this->durationMultiplierForLevel($level)) * 100);
    }

    public function craftDurationMsForLevel(int $level): int
    {
        $duration = (int) round(self::BASE_CRAFT_DURATION_MS * $this->durationMultiplierForLevel($level));

        return max(self::MIN_CRAFT_DURATION_MS, $duration);
    }
}

